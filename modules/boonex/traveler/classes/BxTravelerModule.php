<?php defined('BX_DOL') or die('hack attempt');

class BxTravelerModule extends BxDolModule
{
    private const PAGE = 12;

    public function serviceTrips()
    {
        if (bx_is_api()) {
            return false;
        }

        if (!headers_sent()) {
            header('Cache-Control: private, no-store');
        }
        $viewer = isMember() ? (int)bx_get_logged_profile_id() : 0;
        $canPlan = $viewer && BxDolProfile::getInstance($viewer)->isActive()
            && checkActionModule($viewer, 'plan trips', $this->_aModule['name'])[CHECK_ACTION_RESULT] === CHECK_ACTION_RESULT_ALLOWED;
        $error = '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['traveler_action'])) {
            $error = $this->submit($viewer, $canPlan);
        }

        $this->_oTemplate->addCss('traveler.css');
        $id = $this->number($_GET['trip'] ?? 0);
        $page = min(100000, $this->number($_GET['p'] ?? 0));
        $view = $_GET['show'] ?? 'public';
        $vars = ['csrf_token' => $viewer ? BxDolForm::getCsrfToken() : '', 'viewer' => $viewer];
        $body = $id ? $this->detail($id, $viewer, $canPlan, $page, $vars)
            : $this->indexPage($viewer, $canPlan, $view, $page, $vars);

        return $this->_oTemplate->parseHtmlByName('trips.html', [
            'body' => $body, 'message' => $error ? MsgBox(_t($error)) : '',
            'home' => $this->_oTemplate->link(),
            'bx_if:member' => ['condition' => (bool)$viewer, 'content' => [
                'mine' => $this->_oTemplate->link(['show' => 'personal']),
                'invites' => $this->_oTemplate->link(['show' => 'invites']),
            ]],
            'bx_if:create' => ['condition' => $canPlan, 'content' => ['create' => $this->_oTemplate->link(['show' => 'new'])]],
        ]);
    }

    private function number($value): int
    {
        return (int)filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
    }

    private function submit(int $viewer, bool $canPlan): string
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!$viewer || $viewer !== $this->number($_POST['viewer'] ?? 0)
            || !is_string($token) || !BxDolForm::isCsrfTokenValid($token)) {
            return '_bx_traveler_failed';
        }

        $result = $this->change($viewer, $canPlan, $_POST);
        if (is_string($result)) {
            return $result;
        }

        header('Location: ' . $this->_oTemplate->link($result ? ['trip' => $result] : ['show' => 'personal']), true, 303);
        exit;
    }

    private function change(int $viewer, bool $canPlan, array $data)
    {
        $id = $this->number($data['trip'] ?? 0);
        $revision = $this->number($data['revision'] ?? 0);
        $action = $data['traveler_action'];
        if ($canPlan && ($action === 'create' || ($action === 'edit' && $id))) {
            return $this->save($data, $viewer, $action === 'create' ? 0 : $id, $revision);
        }

        $other = $this->number($data['other'] ?? 0);
        $trip = $this->_oDb->trip($id, $viewer);
        if (!$trip) {
            return '_bx_traveler_failed';
        }

        $owner = (int)$trip['organizer'];
        $mine = $viewer === $owner;
        $note = is_string($data['note'] ?? null) ? $this->lines($data['note']) : null;
        $ok = match ($action) {
            'delete' => ($data['confirm'] ?? '') === '1' && $this->_oDb->deleteTrip($id, $viewer, $revision),
            'leave' => $this->_oDb->removeCompanion($id, $viewer, $viewer),
            'remove' => $mine && $other && $this->_oDb->removeCompanion($id, $viewer, $other),
            'invite' => $mine && $canPlan && $this->friend($viewer, $other) && $this->_oDb->invite($id, $viewer, $other),
            'accept' => $canPlan && $this->friend($viewer, $owner) && $this->_oDb->joinTrip($id, $viewer, $revision),
            'note' => $canPlan && $this->friend($viewer, $owner) && $note !== null
                && !empty($trip['joined']) && get_mb_len($note) <= 2000
                && ($trip['note'] === $note || $this->_oDb->saveNote($id, $viewer, $note)),
            default => false,
        };
        return $ok ? (in_array($action, ['leave', 'delete'], true) ? 0 : $id) : '_bx_traveler_failed';
    }

    private function lines(string $text): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $text));
    }

    private function save(array $data, int $viewer, int $id, int $revision)
    {
        $title = is_string($data['title'] ?? null) ? trim($data['title']) : '';
        $route = is_string($data['route'] ?? null) ? $this->lines($data['route']) : '';
        $story = is_string($data['story'] ?? null) ? $this->lines($data['story']) : '';
        if ($title === '' || get_mb_len($title) > 160 || $route === '' || get_mb_len($route) > 10100 || get_mb_len($story) > 4000) {
            return '_bx_traveler_limits';
        }
        $stops = array_filter(array_map('trim', preg_split('/\R/u', $route) ?: []), 'get_mb_len');
        if (!$stops || count($stops) > 50 || max(array_map('get_mb_len', $stops)) > 200) {
            return '_bx_traveler_limits';
        }

        return $this->_oDb->saveTrip([
            'title' => $title, 'route' => implode("\n", $stops), 'story' => $story,
            'published' => (int)(($data['published'] ?? '') === '1'),
        ], $viewer, $id, $revision) ?: '_bx_traveler_failed';
    }

    private function visible(int $profile): bool
    {
        $person = $profile ? BxDolProfile::getInstance($profile) : null;
        return $person && $person->isActive() && $person->checkAllowedProfileView() === CHECK_ACTION_RESULT_ALLOWED;
    }

    private function friend(int $viewer, int $other): bool
    {
        return $viewer && $other && $viewer !== $other
            && BxDolConnection::getObjectInstance('sys_profiles_friends')->isConnected($viewer, $other, true)
            && $this->contactable($other);
    }

    private function contactable(int $other): bool
    {
        return $this->visible($other) && BxDolProfile::getInstance($other)->checkAllowedProfileContact() === CHECK_ACTION_RESULT_ALLOWED;
    }

    private function indexPage(int $viewer, bool $canPlan, $view, int $page, array $vars): string
    {
        if ($canPlan && $view === 'new') {
            return $this->_oTemplate->editor([], $vars);
        }
        $view = $viewer && in_array($view, ['personal', 'invites'], true) ? $view : 'public';
        $rows = $this->_oDb->listing($view, $viewer, $page * self::PAGE, self::PAGE + 1);
        $more = count($rows) > self::PAGE;
        BxDolProfileQuery::getInstance()->primeInfos(array_column($rows, 'organizer'));
        $items = [];
        foreach (array_slice($rows, 0, self::PAGE) as $row) {
            $owner = (int)$row['organizer'];
            if ($viewer === $owner || ($view === 'public' ? $this->visible($owner) : $this->friend($viewer, $owner))) {
                $items[] = $row;
            } elseif ($view !== 'public') {
                // Keep the exit link without revealing the organizer or itinerary.
                $items[] = ['id' => $row['id'], 'unavailable' => true];
            }
        }
        return $this->_oTemplate->listing($view, $items, $page, $more);
    }

    private function detail(int $id, int $viewer, bool $canPlan, int $page, array $vars): string
    {
        $trip = $this->_oDb->trip($id, $viewer);
        $owner = (int)($trip['organizer'] ?? 0);
        $mine = $owner && $viewer === $owner;
        $invited = isset($trip['joined']) && $this->friend($viewer, $owner);
        if (isset($trip['joined']) && !$invited) {
            return $this->_oTemplate->exitOnly($trip, $vars);
        }
        if (!$mine && !$invited && (empty($trip['published']) || !$this->visible($owner))) {
            return MsgBox(_t('_bx_traveler_missing'));
        }
        if (!$invited) {
            unset($trip['joined'], $trip['note']);
        }
        if ($mine && $canPlan && ($_GET['show'] ?? '') === 'edit') {
            return $this->_oTemplate->editor($trip, $vars);
        }

        $rows = [];
        if ($mine || !empty($trip['joined'])) {
            $rows = $this->_oDb->companions($id, $mine, $page * self::PAGE, self::PAGE + 1);
            BxDolProfileQuery::getInstance()->primeInfos(array_column($rows, 'profile_id'));
        }
        $members = $this->participants($rows, $viewer, $owner);
        $friends = $mine && $canPlan ? $this->friends($viewer, $id) : '';
        return $this->_oTemplate->detail($trip, $members, $friends, $canPlan, $vars, $page, count($rows) > self::PAGE);
    }

    private function participants(array $rows, int $viewer, int $owner): array
    {
        $members = [];
        $friends = BxDolConnection::getObjectInstance('sys_profiles_friends');
        foreach (array_slice($rows, 0, self::PAGE) as $row) {
            $person = (int)$row['profile_id'];
            if ($person === $viewer || ($friends->isConnected($owner, $person, true) && $this->visible($person))) {
                $members[] = $row;
            } elseif ($viewer === $owner) {
                // The organizer may remove the association even after access changes.
                $members[] = ['profile_id' => $person, 'joined' => $row['joined'], 'unavailable' => true];
            }
        }
        return $members;
    }

    private function friends(int $viewer, int $trip): string
    {
        $page = min(100000, $this->number($_GET['friends'] ?? 0));
        $ids = BxDolConnection::getObjectInstance('sys_profiles_friends')->getConnectedContent($viewer, true, $page * self::PAGE, self::PAGE + 1, BX_CONNECTIONS_ORDER_ADDED_DESC);
        BxDolProfileQuery::getInstance()->primeInfos($ids);
        $candidates = array_diff(array_slice($ids, 0, self::PAGE), $this->_oDb->alreadyInvited($trip, $ids));
        $friends = array_filter($candidates, fn($id) => $this->contactable($id));
        return $this->_oTemplate->friends($trip, $friends, $page, count($ids) > self::PAGE);
    }
}

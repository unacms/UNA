<?php defined('BX_DOL') or die('hack attempt');

class BxReferralsModule extends BxDolModule
{
    private const PAGE_SIZE = 12;

    public function serviceReferrals()
    {
        if (bx_is_api() || !isMember() || !BxDolModuleQuery::getInstance()->isEnabledByName('bx_groups')) {
            return false;
        }
        if (!headers_sent()) {
            header('Cache-Control: private, no-store');
        }
        $viewer = (int)bx_get_logged_profile_id();
        if (!$this->active($viewer)) {
            return false;
        }

        $this->_oTemplate->addCss('referrals.css');
        $group = $this->id($_GET['group'] ?? 0);
        $page = min(100000, $this->id($_GET['p'] ?? 0));
        $body = !$group ? $this->directory($viewer, 0, $page) : $this->groupPage($viewer, $group, $page);
        return $this->_oTemplate->parseHtmlByName('referrals.html', ['body' => $body]);
    }

    private function id($value): int
    {
        return (int)filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
    }

    private function active(int $profile): bool
    {
        $person = $profile ? BxDolProfile::getInstance($profile) : null;
        return $person && $person->isActive();
    }

    private function canOpen(int $viewer, int $group): bool
    {
        return $this->active($group) && BxDolProfile::getInstance($group)->getModule() === 'bx_groups'
            && $this->member($viewer, $group)
            && BxDolProfile::getInstance($group)->checkAllowedProfileView() === CHECK_ACTION_RESULT_ALLOWED;
    }

    private function member(int $profile, int $group): bool
    {
        return BxDolConnection::getObjectInstance('bx_groups_fans')->isConnected($profile, $group, true);
    }

    private function contact(int $viewer, int $other): bool
    {
        if (!$this->active($other) || $other === $viewer) {
            return false;
        }
        $person = BxDolProfile::getInstance($other);
        return $person->checkAllowedProfileView() === CHECK_ACTION_RESULT_ALLOWED
            && $person->checkAllowedProfileContact() === CHECK_ACTION_RESULT_ALLOWED;
    }

    private function groupPage(int $viewer, int $group, int $page): string
    {
        if (!$this->canOpen($viewer, $group)) {
            return MsgBox(_t('_bx_referrals_failed'));
        }

        $canSend = checkActionModule($viewer, 'send referrals', $this->_aModule['name'])[CHECK_ACTION_RESULT] === CHECK_ACTION_RESULT_ALLOWED;
        $admin = bx_srv('bx_groups', 'is_admin', [$group, $viewer]);
        $error = '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['referral_action'])) {
            $error = $this->submit($viewer, $group, $canSend, $_POST);
        }
        $view = $_GET['show'] ?? '';
        $body = match (true) {
            $view === 'new' && $canSend => $this->directory($viewer, $group, $page),
            $view === 'totals' && $admin => $this->_oTemplate->totals($this->_oDb->totals($group)),
            default => $this->listing($viewer, $group, $view === 'sentbox', $page),
        };
        return $this->_oTemplate->group($group, $body, $canSend, (bool)$admin, $error);
    }

    private function directory(int $viewer, int $group, int $page): string
    {
        $connections = BxDolConnection::getObjectInstance('bx_groups_fans');
        $offset = $page * self::PAGE_SIZE;
        $limit = self::PAGE_SIZE + 1;
        $ids = $group ? $connections->getConnectedInitiators($group, true, $offset, $limit, BX_CONNECTIONS_ORDER_ADDED_DESC)
            : $connections->getConnectedContent($viewer, true, $offset, $limit, BX_CONNECTIONS_ORDER_ADDED_DESC);
        BxDolProfileQuery::getInstance()->primeInfos($ids);
        $allowed = array_filter(array_slice($ids, 0, self::PAGE_SIZE), fn($id) =>
            $group ? $this->contact($viewer, $id) : $this->canOpen($viewer, $id));
        return $this->_oTemplate->directory($group, $viewer, $allowed, $page, count($ids) > self::PAGE_SIZE);
    }

    private function listing(int $viewer, int $group, bool $sent, int $page): string
    {
        $rows = $this->_oDb->entries($group, $viewer, $sent, $page * self::PAGE_SIZE, self::PAGE_SIZE + 1);
        $other = $sent ? 'recipient' : 'sender';
        BxDolProfileQuery::getInstance()->primeInfos(array_column($rows, $other));
        $items = [];
        foreach (array_slice($rows, 0, self::PAGE_SIZE) as $row) {
            if ($this->member($row[$other], $group) && $this->contact($viewer, $row[$other])) {
                $items[] = $row;
            } elseif ($sent && $row['status'] === 'sent') {
                // Preserve only the sender's withdrawal control after contact is lost.
                $items[] = ['id' => $row['id'], 'status' => 'sent', 'updated' => $row['updated']];
            }
        }
        return $this->_oTemplate->listing($group, $viewer, $sent, $items, $page, count($rows) > self::PAGE_SIZE);
    }

    private function submit(int $viewer, int $group, bool $canSend, array $data): string
    {
        $token = $data['csrf_token'] ?? '';
        if ($viewer !== $this->id($data['viewer'] ?? 0) || $group !== $this->id($data['group'] ?? 0)
            || !is_string($token) || !BxDolForm::isCsrfTokenValid($token)) {
            return '_bx_referrals_failed';
        }
        $result = $this->change($viewer, $group, $canSend, $data);
        if ($result !== 'sentbox' && $result !== 'inbox') {
            return $result;
        }
        header('Location: ' . $this->_oTemplate->link(['group' => $group, 'show' => $result]), true, 303);
        exit;
    }

    private function change(int $viewer, int $group, bool $canSend, array $data): string
    {
        $action = $data['referral_action'];
        if ($action === 'send' && $canSend) {
            return $this->send($viewer, $group, $data);
        }

        $id = $this->id($data['entry'] ?? 0);
        $entry = $this->_oDb->participants($group, $id, $viewer);
        if (!$entry || !is_string($action)) {
            return '_bx_referrals_failed';
        }
        $sender = (int)$entry['sender'] === $viewer;
        $other = (int)$entry[$sender ? 'recipient' : 'sender'];
        if (!($sender && $action === 'cancel') && (!$this->member($other, $group) || !$this->contact($viewer, $other))) {
            return '_bx_referrals_failed';
        }
        if (!$this->_oDb->transition($group, $id, $viewer, $action)) {
            return '_bx_referrals_failed';
        }
        return $sender ? 'sentbox' : 'inbox';
    }

    private function send(int $viewer, int $group, array $data): string
    {
        $recipient = $this->id($data['recipient'] ?? 0);
        $title = is_string($data['title'] ?? null) ? trim($data['title']) : '';
        $details = is_string($data['details'] ?? null) ? trim(str_replace(["\r\n", "\r"], "\n", $data['details'])) : '';
        $request = $data['request_id'] ?? '';
        if (!$recipient || $title === '' || $details === '' || get_mb_len($title) > 160 || get_mb_len($details) > 2000
            || ($data['consent'] ?? '') !== '1' || !is_string($request) || !preg_match('/^[a-f0-9]{32}$/D', $request)) {
            return '_bx_referrals_invalid';
        }
        if (!$this->member($recipient, $group) || !$this->contact($viewer, $recipient)) {
            return '_bx_referrals_failed';
        }
        return $this->_oDb->send($group, $viewer, $recipient, $title, $details, $request) ? 'sentbox' : '_bx_referrals_failed';
    }
}

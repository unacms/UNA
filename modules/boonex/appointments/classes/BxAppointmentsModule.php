<?php defined('BX_DOL') or die('hack attempt');

class BxAppointmentsModule extends BxDolModule
{
    private const MAX_BATCHES = 6;
    private const PAGE_SIZE = 12;
    private const UNAVAILABLE = '_bx_appointments_unavailable';
    private const INVALID = '_bx_appointments_invalid';

    public function serviceAppointments()
    {
        if (bx_is_api() || !isMember()) {
            return false;
        }
        $viewer = (int)bx_get_logged_profile_id();
        $profile = $viewer ? BxDolProfile::getInstance($viewer) : null;
        if (!$profile || !$profile->isActive()) {
            return false;
        }
        if (!headers_sent()) {
            header('Cache-Control: private, no-store');
        }

        $canOffer = $this->allowed($viewer, 'offer appointments');
        $canBook = $this->allowed($viewer, 'book appointments');
        $view = $_GET['show'] ?? 'open';
        $views = $canOffer ? ['open', 'mine', 'history', 'new'] : ['open', 'mine', 'history'];
        if (!in_array($view, $views, true)) {
            $view = 'open';
        }
        $error = '';
        if (isset($_POST['appointment_action'])) {
            $error = $this->submit($viewer, $canOffer, $canBook, $_POST);
            if ($error === '') {
                header('Location: ' . $this->_oTemplate->link(['show' => 'mine']), true, 303);
                exit;
            }
        }
        $this->_oTemplate->addCss('appointments.css');
        $page = min(100000, $this->id($_GET['p'] ?? 0));
        $body = $view === 'new' ? $this->_oTemplate->editor($viewer, $_POST)
            : $this->listing($viewer, $view, $page, $canBook);
        return $this->_oTemplate->schedule($views, $view, $body, $error);
    }

    private function id($value): int
    {
        return (int)filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
    }

    private function allowed(int $profile, string $action): bool
    {
        return checkActionModule($profile, $action, $this->_aModule['name'])[CHECK_ACTION_RESULT] === CHECK_ACTION_RESULT_ALLOWED;
    }

    private function visible(int $other): bool
    {
        $profile = BxDolProfile::getInstance($other);
        return $profile && $profile->isActive()
            && $profile->checkAllowedProfileView() === CHECK_ACTION_RESULT_ALLOWED
            && $profile->checkAllowedProfileContact() === CHECK_ACTION_RESULT_ALLOWED;
    }

    private function available(int $provider, int $viewer): bool
    {
        return $provider !== $viewer && $this->visible($provider)
            && $this->allowed($provider, 'offer appointments');
    }

    private function listing(int $viewer, string $view, int $page, bool $canBook): string
    {
        if ($view === 'open') {
            return $this->offers($viewer, $canBook);
        }

        $rows = $this->_oDb->slots($viewer, $view, $page * self::PAGE_SIZE, self::PAGE_SIZE + 1);
        $previous = $page ? ['p' => $page - 1] : [];
        $next = count($rows) > self::PAGE_SIZE ? ['p' => $page + 1] : [];
        $rows = array_slice($rows, 0, self::PAGE_SIZE);
        BxDolProfileQuery::getInstance()->primeInfos(array_unique(array_filter(array_merge(
            array_column($rows, 'provider'), array_column($rows, 'client')))));
        $visible = [];
        foreach ($rows as $index => $row) {
            // Participants keep their own cancellation control after a privacy change.
            $other = (int)$row['provider'] === $viewer ? (int)$row['client'] : (int)$row['provider'];
            $visible[$other] ??= $other && $this->visible($other);
            $rows[$index]['other'] = $visible[$other] ? $other : 0;
        }
        return $this->_oTemplate->listing($rows, $viewer, $view, $previous, $next, $canBook);
    }

    // A run of hidden slots must not expose a private appointment time in the URL.
    private function continuation(array $row): string
    {
        $session = BxDolSession::getInstance();
        $cursors = $session->getValue('bx_appointments_cursors') ?: [];
        $token = bin2hex(random_bytes(16));
        $cursors[$token] = ['starts' => $row['starts'], 'id' => $row['id']];
        $session->setValue('bx_appointments_cursors', array_slice($cursors, -12, null, true));
        return $token;
    }

    private function offers(int $viewer, bool $canBook): string
    {
        $back = isset($_GET['before']);
        $key = $_GET[$back ? 'before' : 'after'] ?? '';
        $cursor = is_string($key) && preg_match('/^([0-9]{1,12})\.([1-9][0-9]{0,9})$/D', $key, $match)
            ? ['starts' => (int)$match[1], 'id' => (int)$match[2]] : [];
        if (is_string($key) && preg_match('/^[a-f0-9]{32}$/D', $key)) {
            $cursor = BxDolSession::getInstance()->getValue('bx_appointments_cursors')[$key] ?? [];
        }
        $back = $back && $cursor;
        $hasPrevious = (bool)$cursor;
        // A direction change on an empty page must include the last visible slot.
        if ($cursor && ($_GET['include'] ?? '') === '1') {
            $cursor['id'] += $back ? 1 : -1;
        }
        $items = [];
        $allowed = [];
        $rejected = [];
        $remaining = self::MAX_BATCHES;
        $limit = self::PAGE_SIZE * 2;
        do {
            $rows = $this->_oDb->offers($viewer, $cursor, $back, $limit, $rejected);
            BxDolProfileQuery::getInstance()->primeInfos(array_unique(array_column($rows, 'provider')));
            foreach ($rows as $row) {
                $cursor = $row;
                $provider = (int)$row['provider'];
                $allowed[$provider] ??= $this->available($provider, $viewer);
                if (!$allowed[$provider]) {
                    $rejected[$provider] = $provider;
                } else {
                    $items[] = $row + ['other' => $provider];
                    if (count($items) > self::PAGE_SIZE) {
                        break 2;
                    }
                }
            }
        } while (count($rows) === $limit && --$remaining);

        $more = count($items) > self::PAGE_SIZE;
        $items = array_slice($items, 0, self::PAGE_SIZE);
        if ($back) {
            $items = array_reverse($items);
        }
        $keyFor = fn($row) => $row['starts'] . '.' . $row['id'];
        $previous = [];
        if ($hasPrevious) {
            $edge = $back ? end($items) : reset($items);
            $previous = [$back ? 'after' : 'before' => $edge ? $keyFor($edge) : $key];
            if (!$edge) {
                $previous['include'] = 1;
            }
        }
        $next = [];
        if ($more || !$remaining) {
            $edge = $back ? reset($items) : end($items);
            $next = [$back ? 'before' : 'after' => $more ? $keyFor($edge) : $this->continuation($cursor)];
        }
        if ($back) {
            [$previous, $next] = [$next, $previous];
        }
        return $this->_oTemplate->listing($items, $viewer, 'open', $previous, $next, $canBook);
    }

    private function submit(int $viewer, bool $canOffer, bool $canBook, array $data): string
    {
        $token = $data['csrf_token'] ?? '';
        if ($this->id($data['viewer'] ?? 0) !== $viewer || !is_string($token) || !BxDolForm::isCsrfTokenValid($token)) {
            return self::UNAVAILABLE;
        }
        $action = $data['appointment_action'];
        if ($action === 'publish' && $canOffer) {
            return $this->publish($viewer, $data);
        }
        $id = $this->id($data['slot'] ?? 0);
        if ($id && $action === 'book' && $canBook) {
            $slot = $this->_oDb->availability($id);
            if ($slot && $this->available((int)$slot['provider'], $viewer)) {
                return $this->_oDb->book($slot, $viewer);
            }
        }
        if ($id && in_array($action, ['remove', 'cancel'], true) && $this->_oDb->cancel($id, $viewer, $action === 'remove')) {
            return '';
        }
        return self::UNAVAILABLE;
    }

    private function publish(int $viewer, array $data): string
    {
        $service = is_string($data['service'] ?? null) ? trim($data['service']) : '';
        $minutes = $this->id($data['duration'] ?? 0);
        $fee = $data['fee'] ?? null;
        $currency = getParam('currency_code');
        if ($service === '' || get_mb_len($service) > 120 || !$minutes || $minutes > 1440
            || !is_string($fee) || !preg_match('/^[0-9]{1,10}(?:[.,][0-9]{1,2})?$/D', $fee)
            || !preg_match('/^[A-Z]{3}$/D', $currency) || ($data['currency'] ?? '') !== $currency) {
            return self::INVALID;
        }
        $zone = $data['zone'] ?? null;
        $local = $data['start'] ?? null;
        if (!is_string($zone) || !in_array($zone, DateTimeZone::listIdentifiers(), true)
            || !is_string($local) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}$/D', $local)) {
            return self::INVALID;
        }
        $times = $this->instants($local, new DateTimeZone($zone));
        if (count($times) > 1) {
            return '_bx_appointments_ambiguous';
        }
        if (!$times || $times[0] <= time()) {
            return self::INVALID;
        }
        return $this->_oDb->publish([
            'provider' => $viewer, 'service' => $service, 'starts' => $times[0], 'ends' => $times[0] + $minutes * 60,
            'zone' => $zone, 'fee' => str_replace(',', '.', $fee), 'currency' => $currency,
        ]);
    }

    // Round trip every nearby offset to distinguish skipped and repeated local times.
    private function instants(string $local, DateTimeZone $zone): array
    {
        $format = '!Y-m-d\TH:i';
        $wall = DateTimeImmutable::createFromFormat($format, $local, new DateTimeZone('UTC'));
        if (!$wall) {
            return [];
        }
        $time = $wall->getTimestamp();
        $offsets = array_unique(array_column($zone->getTransitions($time - 86400, $time + 86400), 'offset'));
        $matches = [];
        foreach ($offsets as $offset) {
            $instant = $wall->setTimestamp($time - $offset)->setTimezone($zone);
            if ($instant->format('Y-m-d\TH:i') === $local) {
                $matches[] = $instant->getTimestamp();
            }
        }
        return $matches;
    }
}

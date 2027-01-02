<?php defined('BX_DOL') or die('hack attempt');

class BxAppointmentsTemplate extends BxDolModuleTemplate
{
    private function text(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function link(array $params): string
    {
        $url = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=appointments'));
        return bx_append_url_params($url, $params);
    }

    public function schedule(array $views, string $active, string $body, string $error): string
    {
        $links = [];
        foreach ($views as $view) {
            $links[] = [
                'url' => $this->text($this->link(['show' => $view])),
                'current' => $active === $view ? 'page' : 'false',
                'label' => _t('_bx_appointments_' . $view),
            ];
        }
        return $this->parseHtmlByName('appointments.html', [
            'bx_repeat:views' => $links, 'message' => $error ? MsgBox(_t($error)) : '', 'body' => $body,
        ]);
    }

    public function editor(int $viewer, array $data): string
    {
        $currency = $this->text(getParam('currency_code'));
        $vars = [
            'viewer' => $viewer, 'csrf_token' => BxDolForm::getCsrfToken(), 'uid' => bin2hex(random_bytes(6)),
            'currency' => $currency, 'fee_label' => _t('_bx_appointments_fee', $currency),
        ];
        foreach (['service', 'start', 'duration', 'fee'] as $field) {
            $vars[$field] = is_string($data[$field] ?? null) ? $this->text($data[$field]) : '';
        }

        $selected = $data['zone'] ?? date_default_timezone_get();
        $zones = DateTimeZone::listIdentifiers();
        if (!in_array($selected, $zones, true)) {
            $selected = 'UTC';
        }
        foreach ($zones as $zone) {
            $vars['bx_repeat:zones'][] = ['zone' => $zone, 'selected' => $selected === $zone ? 'selected' : ''];
        }
        return $this->parseHtmlByName('editor.html', $vars);
    }

    private function controls(array $row, int $viewer, bool $canBook, string $token): string
    {
        $action = match (true) {
            $row['starts'] <= time(), $row['status'] === 'cancelled' => '',
            $row['status'] === 'booked' => 'cancel',
            (int)$row['provider'] === $viewer => 'remove',
            $canBook => 'book',
            default => '',
        };
        return $action ? $this->parseHtmlByName('control.html', [
            'slot' => $row['id'], 'viewer' => $viewer, 'csrf_token' => $token,
            'action' => $action, 'label' => _t('_bx_appointments_' . $action),
        ]) : '';
    }

    private function participant(array $row, int $viewer): string
    {
        $owner = (int)$row['provider'] === $viewer;
        if ($owner && !$row['client']) {
            return '';
        }
        if (!$row['other']) {
            return _t('_bx_appointments_hidden');
        }
        $person = BxDolProfile::getInstance($row['other']);
        return $this->parseHtmlByName('participant.html', [
            'role' => _t($owner ? '_bx_appointments_client' : '_bx_appointments_provider'),
            'url' => $this->text($person->getUrl()), 'name' => $this->text($person->getDisplayName()),
        ]);
    }

    public function listing(array $rows, int $viewer, string $view, array $previous, array $next, bool $canBook): string
    {
        $token = $rows && $view !== 'history' ? BxDolForm::getCsrfToken() : '';
        $items = [];
        foreach ($rows as $row) {
            $status = $view === 'history' && $row['status'] !== 'cancelled' ? 'ended' : $row['status'];
            $start = (new DateTimeImmutable('@' . $row['starts']))->setTimezone(new DateTimeZone($row['zone']));
            $items[] = [
                'service' => $this->text($row['service']),
                'participant' => $this->participant($row, $viewer),
                'status' => _t('_bx_appointments_status_' . $status),
                'local' => bx_time_js($row['starts'], BX_FORMAT_DATE_TIME, true),
                'source' => $this->text($start->format('Y-m-d H:i e (P)')),
                'duration' => _t('_bx_appointments_minutes', (int)(($row['ends'] - $row['starts']) / 60)),
                'fee' => $this->text(_t_format_currency_ext($row['fee'], ['sign' => $row['currency'] . ' '])),
                'controls' => $this->controls($row, $viewer, $canBook, $token),
            ];
        }
        $link = fn($p) => $this->text($this->link(['show' => $view] + $p));
        return $this->parseHtmlByName('listing.html', [
            'bx_repeat:slots' => $items, 'empty' => $items ? '' : MsgBox(_t('_bx_appointments_empty')),
            'pages' => $this->parseHtmlByName('navigation.html', [
                'bx_if:back' => ['condition' => (bool)$previous, 'content' => [
                    'url' => $link($previous), 'label' => _t('_bx_appointments_previous'),
                ]],
                'bx_if:next' => ['condition' => (bool)$next, 'content' => [
                    'url' => $link($next), 'label' => _t('_bx_appointments_next'),
                ]],
            ]),
        ]);
    }
}

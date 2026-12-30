<?php defined('BX_DOL') or die('hack attempt');

/**
 * The sender can edit the note, but the link always comes from the content object.
 */
class BxBaseFormShareEmail extends BxTemplFormView
{
    private string $sShareUrl;
    private const SUBJECT_LIMIT = 150;
    private const MESSAGE_LIMIT = 1000;

    public function __construct(string $sPage, string $sUrl)
    {
        $this->sShareUrl = $sUrl;
        $aRequired = ['required' => true, 'checker' => ['func' => 'avail', 'error' => _t('_sys_share_email_invalid')]];
        parent::__construct([
            'form_attrs' => [
                'id' => 'sys_share_email_form', 'name' => 'sys_share_email_form', 'method' => 'post',
                'action' => bx_append_url_params(BX_DOL_URL_ROOT . 'page.php', ['o' => $sPage, 'a' => 'share_email']),
                'onsubmit' => 'oBxDolPage.submitShareEmail(this); return false;',
            ],
            'params' => ['db' => ['submit_name' => 'share_send']],
            'inputs' => [
                'share_url' => ['type' => 'hidden', 'name' => 'share_url', 'value' => $sUrl],
                'share_recipient' => [
                    'type' => 'text', 'name' => 'share_recipient', 'caption' => _t('_Email'),
                    'attrs' => ['inputmode' => 'email', 'autocomplete' => 'off', 'maxlength' => 254],
                    'checker' => ['func' => 'email', 'error' => _t('_sys_form_account_input_email_error')],
                ] + $aRequired,
                'share_subject' => [
                    'type' => 'text', 'name' => 'share_subject', 'caption' => _t('_Subject'),
                    'value' => _t('_sys_share_email_subject', getParam('site_title')),
                    'attrs' => ['maxlength' => self::SUBJECT_LIMIT],
                ] + $aRequired,
                'share_message' => [
                    'type' => 'textarea', 'name' => 'share_message', 'caption' => _t('_sys_share_email_message'),
                    'value' => _t('_sys_share_email_intro'),
                    'attrs' => ['maxlength' => self::MESSAGE_LIMIT],
                ] + $aRequired,
                'share_link' => [
                    'type' => 'value', 'name' => 'share_link', 'caption' => _t('_sys_txt_share_popup_url'),
                    'value' => bx_html_attribute($sUrl),
                ],
                'share_send' => ['type' => 'submit', 'name' => 'share_send', 'value' => _t('_sys_form_manage_input_do_send')],
            ],
        ]);
    }

    public static function canShare(): bool
    {
        if (!isLogged() || bx_is_api())
            return false;

        $oAcl = BxDolAcl::getInstance();
        $iAction = $oAcl->getMembershipActionId('share by email', 'system');
        return $iAction && !empty($oAcl->getAction(bx_get_logged_profile_id(), $iAction)['id']);
    }

    public function renderShare(): string
    {
        foreach (['share_recipient', 'share_subject', 'share_message', 'share_send', 'csrf_token'] as $sField) {
            if (isset($_POST[$sField]) && !is_string($_POST[$sField]))
                return MsgBox(_t('_sys_share_email_invalid'));
        }

        $this->initChecker();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !$this->isSubmittedAndValid())
            return $this->getCode(true);

        $sEmail = trim($_POST['share_recipient'] ?? '');
        $sSubject = trim($_POST['share_subject'] ?? '');
        $sMessage = trim($_POST['share_message'] ?? '');
        if (!filter_var($sEmail, FILTER_VALIDATE_EMAIL) || preg_match('/[,;\r\n]/', $sEmail)
            || $sSubject === '' || str_starts_with($sSubject, '=?') || preg_match('/[\x00-\x1f\x7f]/', $sSubject) || get_mb_len($sSubject) > self::SUBJECT_LIMIT
            || $sMessage === '' || get_mb_len($sMessage) > self::MESSAGE_LIMIT) {
            $this->aInputs['share_send']['error'] = _t('_sys_share_email_invalid');
            return $this->getCode(true);
        }

        $iProfile = bx_get_logged_profile_id();
        $iAction = BxDolAcl::getInstance()->getMembershipActionId('share by email', 'system');
        $aCheck = BxDolAclQuery::getInstance()->consumeAction($iProfile, $iAction);
        if (!$aCheck)
            return MsgBox(_t('_sys_share_email_failed'));

        if ($aCheck[CHECK_ACTION_RESULT] !== CHECK_ACTION_RESULT_ALLOWED)
            return MsgBox($aCheck[CHECK_ACTION_MESSAGE]);

        $sSender = BxDolProfile::getInstance($iProfile)->getDisplayName();
        $sBody = _t('_sys_share_email_sender', $sSender) . "\n\n" . $sMessage . "\n\n" . $this->sShareUrl;
        // Don't reveal whether the recipient has an account with notifications turned off.
        $this->deliverShare($sEmail, $sSubject, $sBody);
        return MsgBox(_t('_sys_share_email_submitted'));
    }

    protected function deliverShare(string $sEmail, string $sSubject, string $sBody): void
    {
        // Substitute the note after UNA processes email template markers.
        sendMail($sEmail, '{share_subject}', '{share_body}', 0, [
            'share_subject' => $sSubject, 'share_body' => htmlspecialchars($sBody, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        ], BX_EMAIL_NOTIFY, 'text');
    }
}

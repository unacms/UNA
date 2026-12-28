<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    SMTPMailer SMTP Mailer
 * @ingroup     UnaModules
 *
 * @{
 */

class BxSMTPModule extends BxDolModule
{
    function __construct(&$aModule)
    {
        parent::__construct($aModule);
    }

    function serviceSend ($sRecipientEmail, $sMailSubject, $sMailBody, $sMailHeader, $sMailParameters, $isHtml, $aRecipientInfo = array(), $aCustomHeaders = array())
    {
        return $this->sendMessage([
            'email' => $sRecipientEmail, 'subject' => $sMailSubject, 'body' => $sMailBody,
            'header' => $sMailHeader, 'params' => $sMailParameters, 'html' => $isHtml,
            'recipient' => $aRecipientInfo, 'custom_headers' => $aCustomHeaders,
        ], getParam('bx_smtp_on') == 'on');
    }

    protected function createMailer()
    {
        return new PHPMailer\PHPMailer\PHPMailer(true);
    }

    private function configureMailer($mail)
    {
        $mail->CharSet = 'UTF-8';

        // smtp server auth or not
        $mail->SMTPAuth = 'on' == getParam('bx_smtp_auth');

        // from settings, smtp server secure ssl/tls
        $sParamSecure = getParam('bx_smtp_secure');
        if ('SSL' == $sParamSecure || 'TLS' == $sParamSecure) {

            $mail->SMTPSecure = mb_strtolower($sParamSecure);

            if ('on' == getParam('bx_smtp_allow_selfsigned')) {
                $mail->SMTPOptions = array(
                    'ssl' => array(
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true
                    )
                );
            }
        }

        // from settings, smtp server
        $sParamHost = getParam('bx_smtp_host');
        if ($sParamHost) {
            $mail->Host = $sParamHost;
        }

        // smtp port 25, 465
        $sParamPort = getParam('bx_smtp_port');
        if ((int)$sParamPort > 0) {
            $mail->Port = $sParamPort;
        }

        // from settings, username and password of smtp server
        if (getParam('bx_smtp_oauth_on')) {
            $mail->AuthType = 'XOAUTH2';
            bx_import('MailAuthorization', $this->_aModule);
            bx_import('MailAuthorizationPHPMailer', $this->_aModule);
            $mail->setOAuth(BxSMTPMailAuthorizationPHPMailer::getInstance([
                'mailAddress' => getParam('bx_smtp_from_email'),
                'clientId' => getParam('bx_smtp_oauth_client_id'),
                'tenantId' => getParam('bx_smtp_oauth_tenant_id'),
                'tenantName' => getParam('bx_smtp_oauth_tenant_name'),
                'x509Cert' => getParam('bx_smtp_oauth_cert_public'),
                'x509Key' => getParam('bx_smtp_oauth_cert_private'),
            ]));
        }
        else {
            $mail->Username = getParam ('bx_smtp_username');
            $mail->Password = getParam ('bx_smtp_password');
        }
    }

    private function prepareMessage($mail, $sRecipientEmail, $sMailSubject, $sMailBody, $isHtml, &$aCustomHeaders)
    {
        if (!isset($aCustomHeaders['From'])) {
            $sParamSender = trim(getParam('bx_smtp_from_email'));
            if ($sParamSender) {
                $mail->From = $sParamSender;
            } else {
                $mail->From = getParam('site_email_notify');
            }

            // get site name or some other name as sender's name
            $mail->FromName = getParam ('bx_smtp_from_name');
        }

        if (!isset($aCustomHeaders['Subject'])) {
            $mail->Subject = $sMailSubject;
        }

        $mail->Body = $sMailBody;
        if ($isHtml) {
            $mail->AltBody = bx_html_to_plain_text($sMailBody);
        }

        $mail->WordWrap = 50; // set word wrap

        if (getParam('bx_smtp_test_mode')) {
            $aCustomHeaders['X-Original-To'] = $sRecipientEmail;
            if (isset($aCustomHeaders['Subject'])) {
                $aCustomHeaders['Subject'] = getParam('bx_smtp_test_subj') . $aCustomHeaders['Subject'];
            } else {
                $mail->Subject = getParam('bx_smtp_test_subj') . $mail->Subject;
            }
        }

        $mail->AddAddress(getParam('bx_smtp_test_mode') ? getParam('bx_smtp_test_email') : $sRecipientEmail);

        $mail->IsHTML((bool)$isHtml);
    }

    private function applyHeaders($mail, $aCustomHeaders)
    {
        foreach ($aCustomHeaders as $sHeaderName => $sHeaderValue) {
            if ('From' != $sHeaderName) {
                $mail->addCustomHeader($sHeaderName, $sHeaderValue);
            } elseif (preg_match('/(.+)<(.+)>/', $sHeaderValue, $m)) {
                $mail->setFrom($m[2], trim($m[1]), false);
            } else {
                $mail->setFrom($sHeaderValue, '', false);
            }
        }
    }

    private function sendMessage($aMessage, $bSmtp)
    {
        [
            'email' => $sRecipientEmail, 'subject' => $sMailSubject, 'body' => $sMailBody,
            'header' => $sMailHeader, 'params' => $sMailParameters, 'html' => $isHtml,
            'recipient' => $aRecipientInfo, 'custom_headers' => $aCustomHeaders,
        ] = $aMessage;

        $iRet = false;
        $sErrorMessage = '';

        if ($sRecipientEmail) {

            try {
                $mail = $this->createMailer();
                if ($bSmtp) {
                    $mail->IsSMTP();
                }
                $this->configureMailer($mail);
                $this->prepareMessage($mail, $sRecipientEmail, $sMailSubject, $sMailBody, $isHtml, $aCustomHeaders);
                $this->applyHeaders($mail, $aCustomHeaders);
                $iRet = $mail->send();
            } catch (PHPMailer\PHPMailer\Exception $e) {
                $sErrorMessage = $e->getMessage();
                $this->log("Mailer Error ($sRecipientEmail): " . $sErrorMessage);
            }
        }

        //--- create system event [begin]
        $aAlertData = array(
            'test_mode' => (bool)getParam('bx_smtp_test_mode'),
            'email'     => $sRecipientEmail,
            'subject'   => $sMailSubject,
            'body'      => $sMailBody,
            'header'    => $sMailHeader,
            'params'    => $sMailParameters,
            'recipient' => $aRecipientInfo,
            'html'      => $isHtml,
            'ret'       => $iRet,
            'error_message' => $sErrorMessage,            
        );
        /**
         * @hooks
         * @hookdef hook-profile-send_mail 'profile', 'send_mail' - hook in  $oAccount->isConfirmed check
         * - $unit_name - equals `profile`
         * - $action - equals `send_mail` 
         * - $object_id - not used 
         * - $sender_id - recipient profile_id 
         * - $extra_params - array of additional params with the following array keys:
         *      - `test_mode` - [bool] test mode or not
         *      - `email` - [string] email
         *      - `subject` - [string] letter subject
         *      - `body` - [string] letter body
         *      - `header` - [string] letter header
         *      - `params` - [string] letter params
         *      - `recipient` - [array] recipient info
         *      - `html` - [bool] is html letter or not
         *      - `ret` - [bool] sent successfuly  or not
         *      - `error_message` - [string] error message
         * @hook @ref hook-profile-send_mail
         */
        bx_alert('profile', 'send_mail', $aRecipientInfo && isset($aRecipientInfo['ID']) ? $aRecipientInfo['ID'] : 0, '', $aAlertData);
        //--- create system event [ end ]

        return $iRet;
    }

    // The test is synchronous and never enters the ordinary transport selection or queue.
    private function sendTest($sRecipients, $sSubject, $sBody, $bHtml)
    {
        if (!$sBody) {
            return false;
        }

        $bSent = false;
        foreach (explode(',', $sRecipients) as $sAddress) {
            $sAddress = trim($sAddress);
            if (!PHPMailer\PHPMailer\PHPMailer::validateAddress($sAddress)) {
                continue;
            }

            $bOverride = null;
            $aMessage = [
                'email' => $sAddress, 'subject' => $sSubject, 'body' => $sBody, 'html' => $bHtml,
                'header' => '', 'params' => '', 'recipient' => [], 'custom_headers' => [],
                'email_type' => BX_EMAIL_SYSTEM, 'override_result' => &$bOverride,
            ];
            bx_alert('system', 'check_send_mail', 0, '', $aMessage);
            if ($bOverride === null && $this->sendMessage($aMessage, true)) {
                $bSent = true;
            }
        }

        return $bSent;
    }

    function formTester()
    {
        $aForm = array(
            'params' => ['db' => ['submit_name' => 'tester_submit']],
            'form_attrs' => array(
                'method'   => 'post',
            ),
            'inputs' => array (
                'recipient' => array(
                    'type' => 'text',
                    'name' => 'recipient',
                    'caption' => _t('_bx_smtp_recipient'),
                    'value' => '',
                ),
                'subject' => array(
                    'type' => 'text',
                    'name' => 'subject',
                    'caption' => _t('_bx_smtp_subject'),
                    'value' => '',
                ),
                'body' => array(
                    'type' => 'textarea',
                    'name' => 'body',
                    'caption' => _t('_bx_smtp_body'),
                    'value' => '',
                ),
                'html' => array(
                    'type' => 'checkbox',
                    'name' => 'html',
                    'caption' => _t('_bx_smtp_is_html'),
                    'checked' => false,
                ),
                'tester_submit' => array(
                    'type' => 'submit',
                    'name' => 'tester_submit',
                    'value' => _t("_Submit"),
                ),
            )
        );

        $oForm = new BxTemplFormView($aForm);
        $oForm->initChecker();
        $sMsg = '';
        if ($oForm->isSubmittedAndValid()) {
            $bHtml = bx_get('html', 'post') == 'on';
            $sRecipient = bx_get('recipient', 'post');
            $sSubject = bx_get('subject', 'post');
            $sBody = bx_get('body', 'post');

            // Exercise SMTP even before the operator enables it for site mail.
            $bSent = is_string($sRecipient) && is_string($sSubject) && is_string($sBody)
                && $this->sendTest(bx_process_pass($sRecipient), $sSubject,
                    bx_process_pass($sBody, $bHtml ? BX_DATA_HTML : BX_DATA_TEXT), $bHtml);
            $sMsg = MsgBox(_t($bSent ? '_bx_smtp_send_ok' : '_bx_smtp_send_fail'));
        }

        return $sMsg . $oForm->getCode();
    }

    function log ($s)
    {
        bx_log('bx_smtp_mailer', $s, BX_LOG_ERR);
    }
}

/** @} */

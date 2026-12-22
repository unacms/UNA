#!/usr/bin/env bash
# Run against a disposable installed and seeded development checkout with the RC5 changes.
# See scripts/release/check/rc5.md for fixtures. Keep PHP processes and evidence separate.
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
run_group() {
    local name=$1 filter=$2
    echo "== $name"
    docker compose exec -T -e UNA_SKIP_INSTALL_FOLDER_CHECK=1 -w /opt/una php php -d display_errors=1 ./plugins/bin/phpunit -c tests/phpunit.xml \
        --filter "$filter" --fail-on-empty-test-suite --fail-on-skipped --display-skipped --display-warnings \
        --log-junit "logs/rc5-$name.xml"
}
run_group migrations 'MigrationsDbTest'
accounts=(
    EmailConfirmationRevisit ForgotPasswordApi AccountLifecycle AccountPageProfiles LoginForm
    LoginLogout SignUp Invite ConnectSignIn AuthHandoff
    AccountDelete ProfileSwitch EmailChange ProfileCreate AuthsApi
    TwoFactorLogin LoginEmptySubmit SessionSecurity RememberMeSession AuthButtons
    ConnectModulesConfigured OAuthAuthorize PhoneConfirmation
)
run_group accounts "$(IFS='|'; echo "${accounts[*]}")"
media=(
    ImageTranscoderUnsignedLink ImageTranscoderScript BxDolTranscoderSignature BxDolTranscoderImageApiUrl BxDolPrivacyTest
)
run_group media "$(IFS='|'; echo "${media[*]}")"
features=(
    PageLayoutEmptyColumn TimelineFeedsSwitcher MessengerLiveKitCallsTest MessengerVideoCallsTest MessengerReplyThreadsTest
    MessengerCallWindowTest FriendSuggestionsPendingTest NotificationsUnreadCountTest Digest NotificationsSettings
    AiTrigger AiProxy AIProviderUnaProxy Task GroupChooser
    WebGlassSettings
)
run_group features "$(IFS='|'; echo "${features[*]}")"
# Broad filters can still pass when a whole class is missing from the candidate.
python3 - <<'CHECK'
import xml.etree.ElementTree as ET

required = {
    'migrations': 'MigrationsDbTest',
    'accounts': ('AccountLifecycleTest LoginLogoutTest EmailConfirmationRevisitTest ForgotPasswordApiTest '
                 'TwoFactorLoginTest ConnectSignInTest AuthHandoffTest InvitesRegistrationApiTest OAuthAuthorizeTest'),
    'media': 'ImageTranscoderUnsignedLinkTest ImageTranscoderScriptTest BxDolTranscoderSignatureTest',
    'features': ('MessengerLiveKitCallsTest MessengerReplyThreadsTest NotificationEmailDigestTest '
                 'BxDolAiTriggerTest BxAiProxyTest TasksRc5FixesTest FriendSuggestionsPendingTest '
                 'TimelineFeedsSwitcherTest PageLayoutEmptyColumnTest WebGlassSettingsTest'),
}
cases = set()
for group, classes in required.items():
    tests = ET.parse(f'logs/rc5-{group}.xml').iter('testcase')
    group_cases = {(test.attrib['class'], test.attrib['name']) for test in tests}
    missing = set(classes.split()) - {cls for cls, _ in group_cases}
    if missing:
        raise SystemExit(f'{group} did not exercise {sorted(missing)}')
    cases.update(group_cases)
print(f'{len(cases)} distinct PHP tests')
CHECK

(cd scripts/release/check && python3 -B -m unittest test_packs)
(cd neo && node --test packages/app/lib/{feed-switcher,web-glass-config}.test.ts)

import { Text } from 'app/design/typography'
import { View, Row } from 'app/design/view'
import { NeoButton, NeoButtonLink, Input } from 'app/design/controls';
import { useCurrentUser } from 'app/context/user'
import { useState, useRef, useEffect } from 'react'
import Msg from 'app/ui/molecules/dialogs/msg';
import { fetcher } from 'app/lib/fetcher';
import { useTranslation } from 'react-i18next';
import { FormError } from 'app/components/form-fields/_field';
import { storageClear, appSetting } from 'app/lib/util';
import { Platform } from 'react-native';
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from 'app/ui/molecules/page/card';
import { useRouter, redirectTo } from 'app/lib/hooks/router'
import { clearAllPageCache } from 'app/lib/cache/clear-page-cache'
import { resetAllTabHistory } from 'app/lib/navigation/tab-history'
import { resolvePostConfirmUrl } from 'app/lib/platform/session-cleanup'
import {
    CONFIRM_EMAIL_ENDPOINT,
    RESEND_COOLDOWN_SECONDS,
    RESEND_EMAIL_ENDPOINT,
    buildConfirmEmailBody,
    buildResendEmailBody,
    createSingleFlight,
    parseConfirmEmailResponse,
    parseResendEmailResponse,
    remainingCooldownSeconds,
} from 'app/lib/confirm-email';

export default function ElementConfirmEmail(props) {
    const isWeb = Platform.OS == 'web'
    const { currentUser, setCurrentUser } = useCurrentUser();
    const [showMsg, setShowMsg] = useState(false);
    const [resendMsg, setResendMsg] = useState('');
    const [resendError, setResendError] = useState(false);
    const [inputValue, setInputValue] = useState('');
    const [inputError, setInputError] = useState(false);
    const [isConfirming, setIsConfirming] = useState(false);
    const [isResending, setIsResending] = useState(false);
    const [resendCooldownUntil, setResendCooldownUntil] = useState(0);
    const [resendCooldown, setResendCooldown] = useState(0);
    const router = useRouter();
    const { t } = useTranslation();
    // page data the post-confirm refresh started from (props.data comes from layouts)
    const refreshFromRef = useRef(null);
    const confirmGateRef = useRef(null);
    const resendGateRef = useRef(null);

    // Web, same page: unlock only once the page data is fetched again with the confirmed session,
    // otherwise the page loaded before confirmation shows up (stale join state etc).
    useEffect(() => {
        if (!refreshFromRef.current || props.data === refreshFromRef.current) return;
        refreshFromRef.current = null;
        setCurrentUser({ confirmed: true, confirm_pending: false });
    }, [props.data, setCurrentUser]);

    useEffect(() => {
        if (!resendCooldownUntil) return undefined;
        const id = setInterval(() => {
            const left = remainingCooldownSeconds(resendCooldownUntil);
            setResendCooldown(left);
            if (left <= 0) {
                setResendCooldownUntil(0);
            }
        }, 1000);
        return () => clearInterval(id);
    }, [resendCooldownUntil]);

    const completeConfirmation = (redirect) => {
        const nextUrl = redirect || resolvePostConfirmUrl(props.url);
        storageClear();
        clearAllPageCache();
        resetAllTabHistory();
        if (isWeb) {
            const next = new URL(nextUrl, document.location.href);
            const samePage = next.pathname + next.search === document.location.pathname + document.location.search;
            if (samePage && props.data) {
                // already there (e.g. home showing the right group): refetch instead of a reload
                refreshFromRef.current = props.data;
                router.refresh();
            } else if (samePage) {
                document.location.reload();
            } else {
                document.location = nextUrl;
            }
        } else {
            setCurrentUser({
                confirmed: true,
                confirm_pending: false,
            });
            // Native previously stayed on whatever deep link was under the
            // confirm lock (often previous account's /g/...), so force a clean route.
            redirectTo(router, nextUrl, '/tab0');
        }
    };

    const handleConfirm = async () => {
        const body = buildConfirmEmailBody(inputValue);
        if (!body) {
            setInputError(true);
            return;
        }
        const gate = (confirmGateRef.current ??= createSingleFlight());
        await gate.run(async () => {
            setInputError(false);
            setIsConfirming(true);
            // keep the lock (layouts) while confirming: sockets fired by the confirmation may report a confirmed user first
            setCurrentUser({ confirm_pending: true });
            try {
                // POST + maxAttempts: 1 keeps the code out of URLs and prevents duplicate GET retries.
                const response = await fetcher([CONFIRM_EMAIL_ENDPOINT, null, body], false, { maxAttempts: 1 });
                const result = parseConfirmEmailResponse(response);
                if (result.ok) {
                    completeConfirmation(result.redirect);
                } else {
                    setCurrentUser({ confirm_pending: false });
                    setInputError(true);
                }
            } catch {
                setCurrentUser({ confirm_pending: false });
                setInputError(true);
            } finally {
                setIsConfirming(false);
            }
        });
    };

    const handleResend = async () => {
        if (resendCooldown > 0) return;
        const gate = (resendGateRef.current ??= createSingleFlight());
        await gate.run(async () => {
            setResendError(false);
            setIsResending(true);
            try {
                const body = buildResendEmailBody();
                const response = await fetcher([RESEND_EMAIL_ENDPOINT, null, body], false, { maxAttempts: 1 });
                const result = parseResendEmailResponse(response);
                if (result.alreadyConfirmed) {
                    completeConfirmation(null);
                    return;
                }
                if (result.ok) {
                    const until = Date.now() + RESEND_COOLDOWN_SECONDS * 1000;
                    setResendCooldownUntil(until);
                    setResendCooldown(RESEND_COOLDOWN_SECONDS);
                    setResendMsg(result.message || t('New verification code emailed'));
                    setShowMsg(true);
                } else {
                    setResendError(true);
                }
            } catch {
                setResendError(true);
            } finally {
                setIsResending(false);
            }
        });
    };

    return (
        <View className={`${appSetting('layout', 'page_content_width_default')} ${appSetting('layout', 'page_content_padding_default')} lg:flex-row mx-auto my-auto`}>
            <View className="max-w-xl w-full flex-auto mx-auto py-4 sm:p-8 my-auto gap-y-4">
                <View>
                    <Card padding="p-5 sm:p-6 gap-6">
                        <CardHeader>
                            <CardTitle>{t("Verify your email address")}</CardTitle>
                            <CardDescription>
                                {currentUser?.email
                                    ? t("Enter the verification code we sent to {{email}}.", { email: currentUser.email })
                                    : t("Enter the verification code we sent to your email.")}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="gap-4">
                            <Msg
                                onVisible={showMsg}
                                title={resendMsg || t('New verification code emailed')}
                                handleOk={() => { setShowMsg(false); }}
                            />
                            <View className='gap-4'>
                                <Row className='w-full gap-3 items-center'>
                                    <View className='flex-1 min-w-0'>
                                        <Input
                                            className='w-full'
                                            placeholder={t("Verification code")}
                                            accessibilityLabel={t("Verification code")}
                                            autoComplete="one-time-code"
                                            value={inputValue}
                                            onChangeText={(value) => {
                                                setInputValue(value);
                                                if (inputError) setInputError(false);
                                            }}
                                            onSubmitEditing={handleConfirm}
                                        />
                                    </View>
                                    <NeoButton
                                        style="borderedProminent"
                                        controlSize="regular"
                                        label={t("Verify")}
                                        loading={isConfirming}
                                        disabled={isConfirming}
                                        onPress={handleConfirm}
                                        classNames={{ root: 'self-center shrink-0' }}
                                    />
                                </Row>
                                {inputError && <FormError errorText={t("Code invalid")} />}
                                <View className="flex-row items-center justify-center w-full">
                                    <View className="flex-1 h-px w-full bg-secondary dark:bg-muted-foreground" />
                                    <Text className="mx-4 text-xs text-muted-foreground  font-normal">{t('OR')}</Text>
                                    <View className="flex-1 h-px w-full bg-secondary dark:bg-muted-foreground" />
                                </View>
                                <View className="gap-y-2 w-full">
                                    <NeoButton
                                        style="bordered"
                                        controlSize="regular"
                                        label={resendCooldown > 0 ? t("Resend in {{seconds}}s", { seconds: resendCooldown }) : t("Resend verification email")}
                                        loading={isResending}
                                        disabled={isResending || resendCooldown > 0}
                                        onPress={handleResend}
                                        width="fill"
                                    />
                                    {resendError && <FormError errorText={t("Could not resend verification email. Please try again.")} />}
                                    <NeoButtonLink
                                        href="/logout"
                                        style="bordered"
                                        controlSize="regular"
                                        label={t("Wrong email? Sign out")}
                                        width="fill"
                                    />
                                </View>
                            </View>
                        </CardContent>
                    </Card>
                </View>
            </View>
        </View>
    );
}

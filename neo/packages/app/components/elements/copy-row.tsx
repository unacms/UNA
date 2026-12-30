import { useState } from 'react';
import { Row } from 'app/design/view';
import { Input, NeoButton } from 'app/design/controls';
import { setClipboard } from 'app/lib/util';

type CopyRowProps = Readonly<{
    value: string;
    /** What the button does ("Copy link"): its name for screen readers, or its caption with `showLabel`. */
    label: string;
    showLabel?: boolean;
    /** Accessible name of the field. */
    inputLabel?: string;
}>;

/** A value to copy: a read-only field and a Copy button, which turns into a check for a moment. */
export default function CopyRow({ value, label, showLabel, inputLabel }: CopyRowProps) {
    const [copied, setCopied] = useState(false);
    const handleCopy = async () => {
        try {
            await setClipboard(value);
        } catch {
            // The value stays selectable in the field: copying by hand still works.
            return;
        }
        setCopied(true);
        setTimeout(() => setCopied(false), 1500);
    };

    return (
        <Row className="items-center gap-x-2">
            <Input value={value} readOnly className="flex-1 min-w-0" accessibilityLabel={inputLabel} />
            <NeoButton
                style="bordered"
                image={copied ? 'Check' : 'Copy'}
                label={showLabel ? label : undefined}
                accessibilityLabel={label}
                onPress={handleCopy}
            />
        </Row>
    );
}

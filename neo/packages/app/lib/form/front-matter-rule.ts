import { getFrontMatterErrorLine } from '../markdown/frontmatter.ts';

/** The rule's name: react-hook-form puts it in the error's `type`. */
const RULE = 'frontMatter';

/**
 * `rules` of a Markdown field with the front matter check added: a page saved with broken YAML shows its settings
 * block as text. `message` makes the error's text from the number of the broken line.
 */
export function withFrontMatterRule(rules: Record<string, any>, message: (line: number) => string) {
    const { validate } = rules;
    return {
        ...rules,
        validate: {
            [RULE]: (value: string) => {
                const line = getFrontMatterErrorLine(value);
                return line == null || message(line);
            },
            ...(typeof validate === 'function' ? { custom: validate } : validate),
        },
    };
}

/**
 * The front matter error of a field, for `Field`'s `error`. Empty until the first Save: a line that is still being
 * typed is not a mistake yet. Other errors in the form's state come from UNA, and `Field` has them already.
 */
export function frontMatterErrorText(
    formState: { errors: Record<string, any>; submitCount: number },
    fieldName: string,
): string | undefined {
    const { errors, submitCount } = formState;
    const error = errors[fieldName];
    return submitCount > 0 && error?.type === RULE ? error.message : undefined;
}

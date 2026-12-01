import type { Task } from './tasks';

/**
 * A task's number with its community's prefix (`UNA-12`), before its title as the site shows it,
 * or nothing for a task without one. The number is its own isolated run, left to right, so a
 * title written right to left keeps its direction; the wrapper around it takes the direction of
 * the line it is in, so the gap before the title is on the title's side either way. Screen readers
 * hear the title first and the number at the end of a row's text (taskRowText, taskLineText), so
 * it is hidden from them here.
 */
export function TaskNumber({ task }: Readonly<{ task: Pick<Task, 'identifier'> }>) {
    if (!task.identifier) return null;
    return (
        <span className="task-number" aria-hidden="true">
            <bdi dir="ltr">{task.identifier}</bdi>
        </span>
    );
}

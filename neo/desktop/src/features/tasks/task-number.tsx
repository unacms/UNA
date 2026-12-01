import type { Task } from './tasks';

/**
 * A task's number with its community's prefix (`UNA-12`), before its title as the site shows it,
 * or nothing for a task without one. Its own isolated run, left to right, so a title written
 * right to left keeps its direction. Screen readers hear the title first and the number at the
 * end of a row's text (taskRowText, taskLineText), so it is hidden from them here.
 */
export function TaskNumber({ task }: { task: Pick<Task, 'identifier'> }) {
    if (!task.identifier) return null;
    return (
        <bdi className="task-number" dir="ltr" aria-hidden="true">
            {task.identifier}
        </bdi>
    );
}

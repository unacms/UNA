/** The item of a type in UNA's answer to an action (`[{ type, data }]`). */
export const answerItem = (response: any, type: string): any =>
    Array.isArray(response?.data) ? response.data.find((item: any) => item?.type === type) : undefined;

/** Why UNA refused an action: `msg` of a grid's answer, a message block, or the error of the request. Empty when it didn't. */
export const answerMessage = (response: any): string => {
    const text = response?.data?.msg ?? answerItem(response, 'msg')?.data ?? response?.error;
    return typeof text === 'string' ? text : '';
};

// Like Carbon's addMonthsNoOverflow: Jan 31 + 1 month is Feb 28/29, not Mar 3
export const addMonthsNoOverflow = (date, months) => {
    const result = new Date(date);
    const day = result.getDate();
    result.setDate(1);
    result.setMonth(result.getMonth() + months);
    const lastDay = new Date(result.getFullYear(), result.getMonth() + 1, 0).getDate();
    result.setDate(Math.min(day, lastDay));
    return result;
};

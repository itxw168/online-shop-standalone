/**
 * 排序序号工具
 * 规则：有排序序号的内容按序号排列（升序/降序由页面指定），
 * 未填写排序序号的内容显示为「-」，统一排在已有序号内容之后。
 */

export function parseSortOrder(value: unknown): null | number {
  if (value === null || value === undefined) return null;
  if (typeof value === 'string') {
    const text = value.trim();
    if (text === '') return null;
    const num = Number(text);
    return Number.isFinite(num) ? num : null;
  }
  const num = Number(value);
  return Number.isFinite(num) ? num : null;
}

export function sortOrderText(value: unknown): number | string {
  const num = parseSortOrder(value);
  return num === null ? '-' : num;
}

export function sortEntriesBySortOrder<T>(
  entries: T[],
  getValue: (entry: T) => unknown,
  direction: 'asc' | 'desc' = 'asc',
): T[] {
  return entries
    .map((entry, index) => ({
      entry,
      index,
      order: parseSortOrder(getValue(entry)),
    }))
    .sort((a, b) => {
      if (a.order !== null && b.order !== null) {
        if (a.order !== b.order) {
          return direction === 'asc' ? a.order - b.order : b.order - a.order;
        }
        return a.index - b.index;
      }
      if (a.order !== null) return -1;
      if (b.order !== null) return 1;
      return a.index - b.index;
    })
    .map((item) => item.entry);
}

export function sortItemsBySortOrder<T>(
  items: T[],
  getValue: (item: T) => unknown,
  direction: 'asc' | 'desc' = 'asc',
): T[] {
  return sortEntriesBySortOrder(items, getValue, direction);
}

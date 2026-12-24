export interface TurndownOptions {
  bulletListMarker?: string;
  br?: string;
  codeBlockStyle?: string;
  emDelimiter?: string;
  headingStyle?: string;
  hr?: string;
  strongDelimiter?: string;
  [key: string]: unknown;
}

export default class TurndownService {
  constructor(options?: TurndownOptions);
  addRule(key: string, rule: Record<string, unknown>): TurndownService;
  turndown(input: Node | string): string;
  use(plugin: unknown | unknown[]): TurndownService;
}

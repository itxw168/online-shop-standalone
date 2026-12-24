export interface MarkedOptions {
  async?: boolean;
  breaks?: boolean;
  gfm?: boolean;
  pedantic?: boolean;
  silent?: boolean;
  [key: string]: unknown;
}

export const marked: {
  parse(source: string, options?: MarkedOptions): string | Promise<string>;
} & ((source: string, options?: MarkedOptions) => string | Promise<string>);

export function parse(source: string, options?: MarkedOptions): string | Promise<string>;

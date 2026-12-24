/**
 * 解析当前访问地址是否适合作为客户端分发的公网地址。
 *
 * 规则：
 * - 公网域名（含公网 DDNS 域名，可带端口）或公网 IP：返回当前协议 + 主机 + 端口
 * - 内网 IP、localhost、内网单段主机名、私网 IPv6 等：返回空，页面应改用占位示例
 */
export interface PublicOriginInfo {
  isPublic: boolean;
  origin: string;
}

type IPv4Kind = 'invalid' | 'private' | 'public' | null;

function classifyIPv4(host: string): IPv4Kind {
  const parts = host.split('.');
  if (parts.length !== 4 || !parts.every((p) => /^\d{1,3}$/.test(p))) {
    return null;
  }
  const nums = parts.map(Number);
  if (nums.some((n) => n < 0 || n > 255)) {
    return 'invalid';
  }
  const [a, b] = nums;
  if (a === 0 || a === 10 || a === 127) return 'private';
  if (a === 169 && b === 254) return 'private';
  if (a === 172 && b >= 16 && b <= 31) return 'private';
  if (a === 192 && b === 168) return 'private';
  if (a === 100 && b >= 64 && b <= 127) return 'private';
  if (a >= 224) return 'private';
  return 'public';
}

function isPrivateIPv6(host: string): boolean {
  const h = host.toLowerCase();
  if (h === '::' || h === '::1') return true;
  const mapped = h.match(/^::ffff:(\d{1,3}(?:\.\d{1,3}){3})$/);
  if (mapped) {
    return classifyIPv4(mapped[1]) !== 'public';
  }
  if (/^f[cd][0-9a-f]{0,2}(?::|$)/.test(h)) return true; // fc00::/7 唯一本地地址
  if (/^fe[89ab][0-9a-f]?(?::|$)/.test(h)) return true; // fe80::/10 链路本地地址
  if (/^ff[0-9a-f]{0,2}(?::|$)/.test(h)) return true; // 组播地址
  return false;
}

export function getPublicOriginInfo(): PublicOriginInfo {
  if (typeof window === 'undefined') {
    return { isPublic: false, origin: '' };
  }
  const { hostname, origin, protocol } = window.location;
  if (protocol !== 'http:' && protocol !== 'https:') {
    return { isPublic: false, origin: '' };
  }
  const host = String(hostname || '')
    .toLowerCase()
    .replace(/^\[|\]$/g, '');
  if (!host) {
    return { isPublic: false, origin: '' };
  }
  if (host === 'localhost' || host.endsWith('.localhost')) {
    return { isPublic: false, origin: '' };
  }

  const v4 = classifyIPv4(host);
  if (v4 === 'private' || v4 === 'invalid') {
    return { isPublic: false, origin: '' };
  }
  if (v4 === 'public') {
    return { isPublic: true, origin };
  }

  if (host.includes(':')) {
    if (isPrivateIPv6(host)) {
      return { isPublic: false, origin: '' };
    }
    return { isPublic: true, origin };
  }

  // 单段主机名通常是内网主机名，不能用于客户端公网分发
  if (!host.includes('.')) {
    return { isPublic: false, origin: '' };
  }
  if (/(^|\.)(localhost|local|lan|internal|home\.arpa)$/.test(host)) {
    return { isPublic: false, origin: '' };
  }
  return { isPublic: true, origin };
}

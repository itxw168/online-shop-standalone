/**
 * 管理员密码规则（与 inc/password_policy.php 保持一致）：
 * 至少 6 位；只能使用 ASCII 英文、数字和常见英文符号；
 * 不能包含 123、321、111 这类连续或重复数字段。
 */
export function adminPasswordError(password: string): string {
  if (password.length < 6) return '管理员密码至少 6 位';
  if (password.length > 128) return '管理员密码不能超过 128 位';
  if (!/^[\x21-\x7E]+$/.test(password)) {
    return '管理员密码只能使用英文大小写字母、数字和常见英文符号，不能包含中文或空格';
  }
  for (let i = 0; i + 2 < password.length; i++) {
    const a = password.charCodeAt(i);
    const b = password.charCodeAt(i + 1);
    const c = password.charCodeAt(i + 2);
    if (a < 48 || a > 57 || b < 48 || b > 57 || c < 48 || c > 57) continue;
    if (
      (b === a + 1 && c === b + 1) ||
      (b === a - 1 && c === b - 1) ||
      (a === b && b === c)
    ) {
      return '管理员密码不能包含 123、321、111 这类连续或重复的数字段';
    }
  }
  return '';
}

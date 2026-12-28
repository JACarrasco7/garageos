export function isActivePath(currentUrl: string, targetPath: string): boolean {
  const current = currentUrl.split(/[?#]/)[0] || '/';
  const target = targetPath === '/' ? '/' : targetPath.replace(/\/+$/, '');

  if (target === '/') {
    return current === '/';
  }

  return current === target || current.startsWith(`${target}/`);
}

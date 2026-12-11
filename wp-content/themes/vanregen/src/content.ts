export function configuredCopy(
  live: Record<string, string> | undefined,
  initial: Record<string, string> | undefined,
  key: string,
  fallback: string,
): string {
  const value = live?.[key] ?? initial?.[key];
  return typeof value === 'string' ? value.trim() : fallback;
}

export function contactValues(values: string[] | undefined, primary?: string | null): string[] {
  return [...new Set((values ?? (primary ? [primary] : [])).map((value) => value.trim()).filter(Boolean))];
}

export function contactFormAddress(address: string): string {
  return address.replace(/\bPlant Gat\b/gi, 'Plant Gate');
}

export interface TurnstileApi {
  render(el: HTMLElement, opts: Record<string, unknown>): string;
  reset(id: string): void;
  remove(id: string): void;
}

declare global {
  interface Window {
    turnstile?: TurnstileApi;
  }
}

let loading: Promise<TurnstileApi> | undefined;

export function loadTurnstile(): Promise<TurnstileApi> {
  return (loading ??= new Promise((resolve, reject) => {
    const s = document.createElement('script');

    const fail = (): void => {
      s.remove();
      loading = undefined;
      reject(new Error('Turnstile sa nenačítal'));
    };

    s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
    s.async = true;
    s.onload = () => (window.turnstile ? resolve(window.turnstile) : fail());
    s.onerror = fail;
    document.head.appendChild(s);
  }));
}

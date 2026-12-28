const base = import.meta.env.VITE_API_URL ?? "";

export class ApiError extends Error {
  status: number;
  errors: Record<string, string[]>;
  code?: string;

  constructor(status: number, message: string, errors: Record<string, string[]> = {}, code?: string) {
    super(message);
    this.status = status;
    this.errors = errors;
    this.code = code;
  }
}

function readCookie(name: string): string | null {
  const prefix = `${name}=`;
  for (const part of document.cookie.split(";")) {
    const trimmed = part.trim();
    if (trimmed.startsWith(prefix)) {
      return decodeURIComponent(trimmed.slice(prefix.length));
    }
  }
  return null;
}

let csrfReady = false;

async function ensureCsrf(): Promise<void> {
  if (csrfReady) {
    return;
  }
  await fetch(`${base}/sanctum/csrf-cookie`, { credentials: "include" });
  csrfReady = true;
}

export async function api<T>(path: string, options: RequestInit = {}): Promise<T> {
  await ensureCsrf();
  const response = await send(path, options);
  if (response.status === 419) {
    csrfReady = false;
    await ensureCsrf();
    return read<T>(await send(path, options));
  }
  return read<T>(response);
}

async function send(path: string, options: RequestInit): Promise<Response> {
  const headers = new Headers(options.headers);
  headers.set("Accept", "application/json");
  if (options.body && !headers.has("Content-Type")) {
    headers.set("Content-Type", "application/json");
  }
  const token = readCookie("XSRF-TOKEN");
  if (token) {
    headers.set("X-XSRF-TOKEN", token);
  }
  return fetch(`${base}${path}`, { ...options, headers, credentials: "include" });
}

async function read<T>(response: Response): Promise<T> {
  if (response.status === 204) {
    return undefined as T;
  }
  const payload = (await response.json().catch(() => ({}))) as {
    message?: string;
    errors?: Record<string, string[]>;
    code?: string;
  };
  if (!response.ok) {
    throw new ApiError(response.status, payload.message ?? "Erreur", payload.errors ?? {}, payload.code);
  }
  return payload as T;
}

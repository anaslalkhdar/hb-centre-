import { createContext, useContext, useEffect, useMemo, useState, type ReactNode } from "react";
import { api } from "./api";
import type { AuthUser } from "./types";

type AuthValue = {
  user: AuthUser | null;
  ready: boolean;
  can: (permission: string) => boolean;
  setUser: (user: AuthUser | null) => void;
  logout: () => Promise<void>;
};

const AuthContext = createContext<AuthValue | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<AuthUser | null>(null);
  const [ready, setReady] = useState(false);

  useEffect(() => {
    api<{ data: AuthUser }>("/api/v1/me")
      .then((response) => setUser(response.data))
      .catch(() => setUser(null))
      .finally(() => setReady(true));
  }, []);

  const value = useMemo<AuthValue>(
    () => ({
      user,
      ready,
      can: (permission) => user?.permissions.includes(permission) ?? false,
      setUser,
      logout: async () => {
        await api("/api/v1/logout", { method: "POST" });
        setUser(null);
      },
    }),
    [user, ready],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthValue {
  const value = useContext(AuthContext);
  if (!value) {
    throw new Error("AuthProvider manquant");
  }
  return value;
}

import { useState, useEffect } from "react";
import { AuthContext } from "./AuthContext";
import apiRequest from "../services/api";

export function AuthProvider({ children }) {
    const [user, setUser] = useState(null);
    const [loading, setLoading] = useState(true);
    console.log(user)
    // Fetch user details from server. (Because React can't access cookie by design)
    useEffect(() => {
        apiRequest("/api/auth/me")
            .then((data) => setUser(data.user))
            .catch(() => setUser(null))
            .finally(() => setLoading(false));
    }, []);

    const register = async (email, password) => {
        const data = await apiRequest("/api/auth/register", {
            method: "POST",
            body: JSON.stringify({ email, password }),
        });
        const userData = await apiRequest("/api/auth/me");
        setUser(userData.user);
        return data;
    };

    const login = async (email, password) => {
        const data = await apiRequest("/api/auth/login", {
            method: "POST",
            body: JSON.stringify({ email, password }),
        });
        const userData = await apiRequest("/api/auth/me");
        setUser(userData.user);
        return data;
    };

    const logout = async () => {
        await apiRequest("/api/auth/logout", { method: "POST" });
        setUser(null);
    };

    return (
        <AuthContext.Provider value={{ user, loading, register, login, logout }}>
            {children}
        </AuthContext.Provider>
    );
}
import { Navigate, Outlet } from "react-router";
import { AuthContext } from "../context/AuthContext";
import { useContext } from "react";

function ProtectedRoute() {
    const { user, loading } = useContext(AuthContext);
    if (loading) return <p>Loading...</p>;
    if (!user) return <Navigate to="/login" replace />;
    return <Outlet />;
}

export default ProtectedRoute;
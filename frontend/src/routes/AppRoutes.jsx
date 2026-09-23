import { Routes, Route } from "react-router";
import Login from "../pages/Login";
import Register from "../pages/Register";
import Dashboard from "../pages/Dashboard";
import Vault from "../pages/Vault";
import RecipientVault from "../pages/RecipientVault";
import ProtectedRoute from "./ProtectedRoute";

function AppRoutes() {
    return (
        <Routes>
            <Route path="/register" element={<Register/>} />
            <Route path="/login" element={<Login/>} />
            <Route path="/vault/access/:id" element={<RecipientVault/>} />

            {/* Protected routes. */}
            <Route element={<ProtectedRoute />}>
                <Route path="/dashboard" element={<Dashboard/>} />
                <Route path="/vault/:id" element={<Vault/>} />
            </Route>
        </Routes>
    );
}

export default AppRoutes;
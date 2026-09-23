import { useContext } from "react";
import { useNavigate } from "react-router";
import { AuthContext } from "../context/AuthContext";

function Navbar() {
    const { user, logout } = useContext(AuthContext);
    const navigate = useNavigate();

    const handleLogout = async () => {
        try {
            await logout();
            navigate("/login");
        } catch (error) {
            console.log(error);
        }
    };

    return (
        <nav className="bg-white border-b border-slate-200">
            <div className="container h-16 flex items-center justify-between">
                <span className="text-xl">
                <button className="font-semibold text-slate-900"
                    onClick={() => navigate(user ? "/dashboard" : "/login")}     
                > Digital Legacy Vault </button>
                </span>

                <div className="flex items-center gap-4">
                    {user ? (
                        <>
                            <span className="hidden sm:block text-sm text-slate-500">
                                {user.email}
                            </span>
                            <button className="text-sm text-slate-600 hover:text-slate-900"
                                onClick={() => navigate("/dashboard")} 
                            > Dashboard </button>
                            <button className="text-sm text-slate-600 hover:text-slate-900"
                                onClick={handleLogout}    
                            > Logout </button>
                        </>
                    ) : (
                        <>
                            <button className="text-sm text-slate-600 hover:text-slate-900"
                                onClick={() => navigate("/login")} 
                            > Login </button>
                            <button className="btn btn-primary text-sm"
                                onClick={() => navigate("/register")} 
                            > Register </button>
                        </>
                    )}
                </div>
            </div>
        </nav>
    );
}

export default Navbar;
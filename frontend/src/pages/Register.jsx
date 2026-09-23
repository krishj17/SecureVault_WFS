import { useState } from "react";
import { useNavigate } from "react-router";
import { useContext } from "react";
import { AuthContext } from "../context/AuthContext";

function Register() {
    const { register } = useContext(AuthContext);
    const navigate = useNavigate();

    const [email, setEmail] = useState("");
    const [password, setPassword] = useState("");
    const [error, setError] = useState("");
    const [loading, setLoading] = useState(false);

    const handleSubmit = async () => {
        setError("");
        setLoading(true);

        try {
            await register(email, password);
            navigate("/dashboard");
        } catch (error) {
            setError(error.message);
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="min-h-screen flex items-center justify-center">
            <div className="w-full max-w-md">
                <h1 className="text-2xl font-semibold mb-6">Create Account</h1>
                {
                    error && (
                        <p className="mb-4 text-red-600">
                            {error}
                        </p>
                    )
                }

                <div>
                    <div className="mb-4">
                        <label className="block mb-1">Email</label>
                        <input type="email" className="w-full border rounded px-3 py-2" required
                            value={email} onChange={(e) => setEmail(e.target.value)}   
                        />
                    </div>

                    <div className="mb-4">
                        <label className="block mb-1">Password</label>
                        <input type="password" className="w-full border rounded px-3 py-2" required
                            value={password} onChange={(e) => setPassword(e.target.value)}     
                        />
                    </div>

                    <button type="button" disabled={loading} className="w-full bg-blue-600 text-white rounded px-4 py-2 cursor-pointer"
                        onClick={handleSubmit}
                    >
                        {loading ? "Creating account..." : "Register"}
                    </button>
                </div>

                <p className="mt-4">
                    Already have an account?{" "}
                    <button type="button" className="text-blue-600 cursor-pointer"
                        onClick={() => navigate("/login")}   
                    >
                        Login
                    </button>
                </p>
            </div>
        </div>
    );
}

export default Register;


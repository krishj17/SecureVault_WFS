import { useEffect, useState } from "react";
import { useParams } from "react-router";

function RecipientVault() {
    const { id } = useParams();

    const [vault, setVault] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    const fetchVault = async () => {
        try {
            const token = new URLSearchParams(window.location.search).get("token");

            if (!token) {
                throw new Error("Vault access token is missing.");
            }

            const response = await fetch(
                `${import.meta.env.VITE_API_BASE_URL}/access/${id}?token=${encodeURIComponent(token)}`
            );

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || "Unable to access vault.");
            }

            setVault(data.vault);
        } catch (error) {
            setError(error.message);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        (function fetchRecipientVault() {
            fetchVault();
        })();
    });

    if (loading) {
        return (
            <div className="min-h-[calc(100vh-64px)] py-10">
                <div className="container">
                    <p className="text-center text-sm text-slate-500">
                        Loading vault...
                    </p>
                </div>
            </div>
        );
    }

    if (error) {
        return (
            <div className="min-h-[calc(100vh-64px)] py-10">
                <div className="container">
                    <div className="mx-auto max-w-xl rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700">
                        {error}
                    </div>
                </div>
            </div>
        );
    }

    return (
        <div className="min-h-[calc(100vh-64px)] py-8 sm:py-10">
            <div className="container">

                {/* Header */}
                <div className="mb-8">
                    <p className="mb-1 text-xs font-semibold uppercase tracking-wide text-blue-600">
                        Digital Legacy Vault
                    </p>

                    <h1 className="text-3xl font-semibold text-slate-900">
                        {vault.name}
                    </h1>

                    <p className="mt-2 text-sm text-slate-500">
                        This vault has been released to you by its owner.
                    </p>
                </div>

                {/* Vault Information */}
                <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div className="card p-4">
                        <p className="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Status
                        </p>

                        <p className="mt-1 font-semibold text-rose-600">
                            Released
                        </p>
                    </div>

                    <div className="card p-4">
                        <p className="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Released At
                        </p>

                        <p className="mt-1 font-semibold text-slate-900">
                            {new Date(vault.releasedAt).toLocaleString([], {
                                dateStyle: "medium",
                                timeStyle: "short"
                            })}
                        </p>
                    </div>
                </div>

                {/* Vault Items */}
                {vault.items?.length === 0 ? (
                    <div className="card mx-auto max-w-xl px-6 py-12 text-center">
                        <h2 className="text-xl font-semibold text-slate-900">
                            No items in this vault
                        </h2>

                        <p className="mt-2 text-sm text-slate-500">
                            The vault does not contain any stored information.
                        </p>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                        {vault.items.map((item) => (
                            <div
                                key={item._id}
                                className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
                            >
                                <h2 className="text-lg font-semibold text-slate-900">
                                    {item.title}
                                </h2>

                                <div className="mt-4 rounded-lg bg-slate-50 p-4">
                                    <p className="whitespace-pre-wrap text-sm leading-6 text-slate-700">
                                        {item.content}
                                    </p>
                                </div>
                            </div>
                        ))}
                    </div>
                )}

            </div>
        </div>
    );
}

export default RecipientVault;
import { useState } from "react";
import apiRequest from "../services/api";

function VaultManager({ vault, onClose, setVaults }) {
    const isEditing = Boolean(vault);

    const [name, setName] = useState(vault?.name || "");
    const [recipients, setRecipients] = useState(vault?.recipients?.join(", ") || "");
    const [checkInInterval, setCheckInInterval] = useState(vault?.checkInInterval || "");
    const [gracePeriod, setGracePeriod] = useState(vault?.gracePeriod || 0);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState("");

    const handleSubmit = async () => {
        try {
            setLoading(true);
            setError("");

            const recipientList = recipients.split(",").map((email) => email.trim()).filter(Boolean);

            const body = {
                name: name.trim(),
                recipients: recipientList,
                checkInInterval: Number(checkInInterval),
                gracePeriod: Number(gracePeriod),
            };

            const data = isEditing
                ? await apiRequest(`/api/vault/update/${vault._id}`, {
                    method: "PUT",
                    body: JSON.stringify(body),
                })
                : await apiRequest("/api/vault/create", {
                    method: "POST",
                    body: JSON.stringify(body),
                });
            console.log(data)
            if (isEditing) {
                setVaults((curr) => curr.map((item) => item._id === vault._id ? data.vault : item));
            } else {
                setVaults((curr) => [data.vault, ...curr]);
            }

            onClose(); // close the dialoge box.
        } catch (err) {
            console.log(err)
            setError(err.message);
        } finally {
            setLoading(false);
        };
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 px-4">
            <div className="w-full max-w-lg rounded-xl bg-white shadow-xl">

                <div className="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 className="text-lg font-semibold text-slate-900">
                            {isEditing ? "Edit Vault" : "Create Vault"}
                        </h2>
                    </div>
                    <button type="button" className="text-xl leading-none text-slate-400 hover:text-slate-700"
                        onClick={onClose}
                    > × </button>
                </div>

                <div className="space-y-4 px-5 py-5">
                    {error && (
                        <div className="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                            {error}
                        </div>
                    )}
                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">
                            Vault name
                        </label>
                        <input type="text" className="input" required  
                            value={name} onChange={(e) => setName(e.target.value)}
                        />
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">
                            Recipient emails
                        </label>
                        <input type="text" className="input" placeholder="person1@example.com, person2@example.com" required
                            value={recipients} onChange={(e) => setRecipients(e.target.value)} 
                        />
                        <p className="mt-1 text-xs text-slate-500">
                            Separate multiple email addresses with commas.
                        </p>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label className="mb-1 block text-sm font-medium text-slate-700">
                                Check-in interval
                            </label>
                            <div className="flex items-center gap-2">
                                <input type="number" min="1" className="input" required
                                    value={checkInInterval} onChange={(e) => setCheckInInterval(e.target.value)} 
                                />
                                <span className="text-sm text-slate-500">minutes</span>
                            </div>
                        </div>

                        <div>
                            <label className="mb-1 block text-sm font-medium text-slate-700">
                                Grace period
                            </label>
                            <div className="flex items-center gap-2">
                                <input type="number" min="0" className="input" required
                                    value={gracePeriod} onChange={(e) => setGracePeriod(e.target.value)} 
                                />
                                <span className="text-sm text-slate-500">minutes</span>
                            </div>
                        </div>
                    </div>

                    <div className="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" className="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"
                            onClick={onClose}    
                        > Cancel </button>

                        <button type="buttton" className="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                            onClick={handleSubmit}
                            disabled={loading}   
                        >
                            {
                                loading
                                ? isEditing ? "Saving..." : "Creating..."
                                : isEditing ? "Save Changes" : "Create Vault"
                            }
                        </button>
                    </div>

                </div>
            </div>
        </div>
    );
}

export default VaultManager;

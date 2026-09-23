import { useState } from "react";
import { useNavigate } from "react-router";
import apiRequest from "../services/api";

function VaultCard({ vault, setError, setVaults, onEdit, onDelete}) {
    const navigate = useNavigate();
    const [isCheckingIn, setIsCheckingIn] = useState(false);

    const handleCheckIn = async () => {
        try {
            setIsCheckingIn(true);
            setError("");
            const data = await apiRequest(`/api/vault/${vault._id}/checkin`, { method: "POST" });
            setVaults((curr) => curr.map((v) => (v._id === vault._id ? data.vault : v)));
        } catch (err) {
            setError(err.message);
        } finally {
            setIsCheckingIn(false);
        }
    };

    const formatDate = (date) => date ? new Date(date).toLocaleString([], { dateStyle: "medium", timeStyle: "short" }) : "N/A";

    const statusStyles = {
        active: "bg-emerald-50 text-emerald-700 border-emerald-200",
        in_grace_period: "bg-amber-50 text-amber-700 border-amber-200",
        released: "bg-rose-50 text-rose-700 border-rose-200",
    };
    const statusLabels = {
        active: "Active",
        in_grace_period: "Grace Period",
        released: "Released",
    };

    return (
        <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between gap-4">
            {/* Header */}
            <div className="flex items-start justify-between gap-3">
                <div>
                    <h2 className="text-lg font-bold text-slate-900 capitalize">{vault.name}</h2>
                    <span className={`inline-block mt-1 px-2 py-0.5 rounded-full text-xs font-semibold border ${statusStyles[vault.status] || "bg-slate-100 text-slate-700"}`}>
                        {statusLabels[vault.status] || vault.status}
                    </span>
                </div>
                <div>
                    {vault.status !== "released" && (
                        <button className="text-xs font-medium text-slate-600 hover:text-slate-900 px-2.5 py-1 rounded-md border border-slate-200 hover:bg-slate-50"
                            onClick={() => onEdit(vault)}
                        > Edit </button>
                    )}
                    <button className="px-2.5 py-1 text-sm font-medium text-rose-600 border border-rose-200 rounded-lg hover:bg-rose-50" 
                        onClick={() => onDelete(vault)}
                    > Delete </button>
                </div>
            </div>

            {/* Info Rows */}
            <div className="space-y-2 py-3 border-y border-slate-100 text-sm">
                <div className="flex items-center justify-between">
                    <span className="text-slate-500">Recipients</span>
                    <span className="font-semibold text-slate-800">{vault.recipients?.length || 0}</span>
                </div>
                <div className="flex items-center justify-between">
                    <span className="text-slate-500">Check-in interval</span>
                    <span className="font-semibold text-slate-800">{vault.checkInInterval} min</span>
                </div>
                <div className="flex items-center justify-between">
                    <span className="text-slate-500">Grace Period</span>
                    <span className="font-semibold text-slate-800">{vault.gracePeriod} min</span>
                </div>
                <div className="flex items-center justify-between">
                    <span className="text-slate-500">Next check-in</span>
                    <span className="font-semibold text-slate-800">
                        {vault.status === "released" ? "Vault released" : formatDate(vault.nextCheckAt)}
                    </span>
                </div>
            </div>

            {/* Actions */}
            <div className="flex items-center justify-between gap-2 pt-1">
                <button onClick={() => navigate(`/vault/${vault._id}`)} className="px-3.5 py-1.5 text-sm font-medium text-slate-700 border border-slate-200 rounded-lg hover:bg-slate-50">
                    Open Vault
                </button>

                {vault.status !== "released" && (
                    <button onClick={handleCheckIn} disabled={isCheckingIn} className="px-4 py-1.5 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 disabled:opacity-50">
                        {isCheckingIn ? "Checking in..." : "I am active"}
                    </button>
                )}
            </div>
        </div>
    );
}

export default VaultCard;
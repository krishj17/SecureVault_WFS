import { useEffect, useState } from "react";
import { useNavigate, useParams } from "react-router";
import apiRequest from "../services/api";
import VaultItemManager from "../components/VaultItemManager";
import VaultItemCard from "../components/VaultItemCard";

function Vault() {
    const { id } = useParams();
    const navigate = useNavigate();

    const [vault, setVault] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    // Manage vault item
    const [managingItem, setManagingItem] = useState(null);
    const [showItemManager, setShowItemManager] = useState(false);

    // Delete vault item
    const [itemToDelete, setItemToDelete] = useState(null);
    const [showDeleteDialog, setShowDeleteDialog] = useState(false);

    const fetchVault = async () => {
        try {
            setError("");
            const data = await apiRequest(`/api/vault/${id}`);
            setVault(data.vault);
        } catch (error) {
            setError(error.message);
        } finally {
            setLoading(false);
        }
    };

    const handleDeleteItem = async () => {
        try {
            setError("");

            await apiRequest(`/api/vault/${id}/item/${itemToDelete._id}`, {
                method: "DELETE"
            });

            setVault((curr) => ({
                ...curr,
                items: curr.items.filter((item) => item._id !== itemToDelete._id)
            }));

            setShowDeleteDialog(false);
            setItemToDelete(null);
        } catch (err) {
            setError(err.message);
        }
    };

    useEffect(() => {
        (function fetchVaultData() {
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

    if (!vault) {
        return (
            <div className="min-h-[calc(100vh-64px)] py-10">
                <div className="container">
                    <div className="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        {error || "Vault not found."}
                    </div>
                </div>
            </div>
        );
    }

    return (
        <div className="min-h-[calc(100vh-64px)] py-8 sm:py-10">
            <div className="container">

                {/* Header */}
                <div className="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <button
                            onClick={() => navigate("/dashboard")}
                            className="mb-3 text-sm font-medium text-slate-500 hover:text-slate-800"
                        > ← Back to Dashboard </button>

                        <h1 className="text-3xl font-semibold text-slate-900">
                            {vault.name}
                        </h1>

                        <p className="mt-2 text-sm text-slate-500">
                            Manage the information stored in this vault.
                        </p>
                    </div>

                    {vault.status !== "released" && (
                        <button
                            className="btn btn-primary"
                            onClick={() => {
                                setManagingItem(null);
                                setShowItemManager(true);
                            }}
                        > + Add Item </button>
                    )}
                </div>

                {/* Error Handling */}
                {error && (
                    <div className="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        {error}
                    </div>
                )}

                {/* Vault Information */}
                <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div className="card p-4">
                        <p className="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Status
                        </p>
                        <p className="mt-1 font-semibold capitalize text-slate-900">
                            {vault.status.replace("_", " ")}
                        </p>
                    </div>

                    <div className="card p-4">
                        <p className="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Recipients
                        </p>
                        <p className="mt-1 font-semibold text-slate-900">
                            {vault.recipients?.length || 0}
                        </p>
                    </div>

                    <div className="card p-4">
                        <p className="text-xs font-medium uppercase tracking-wide text-slate-500">
                            Items
                        </p>
                        <p className="mt-1 font-semibold text-slate-900">
                            {vault.items?.length || 0}
                        </p>
                    </div>
                </div>

                {/* Vault Items */}
                {vault.items && vault.items.length === 0 
                ? (
                    <div className="card mx-auto max-w-xl px-6 py-12 text-center">
                        <div className="mx-auto mb-4 flex h-11 w-11 items-center justify-center rounded-lg bg-blue-50 text-xl text-blue-600">
                            + 
                        </div>

                        <h2 className="text-xl font-semibold text-slate-900">
                            No items yet
                        </h2>

                        <p className="mx-auto mt-2 mb-6 max-w-md text-sm leading-6 text-slate-500">
                            Add information that you want to keep inside this vault.
                        </p>

                        {vault.status !== "released" && (
                            <button
                                className="btn btn-primary"
                                onClick={() => {
                                    setManagingItem(null);
                                    setShowItemManager(true);
                                }}
                            > Add Your First Item </button>
                        )}
                    </div>
                ) : (
                    <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                        {vault.items.map((item) => (
                            <VaultItemCard 
                                key={item._id}
                                vault={vault}
                                item={item}
                                setManagingItem={setManagingItem}
                                setShowItemManager={setShowItemManager}
                                setItemToDelete={setItemToDelete}
                                setShowDeleteDialog={setShowDeleteDialog}
                            />
                        ))}
                    </div>
                )}
            </div>

            {/* Item Manager Dialog */}
            {showItemManager && (
                <VaultItemManager
                    vaultId={id}
                    item={managingItem}
                    onClose={() => {
                        setShowItemManager(false);
                        setManagingItem(null);
                    }}
                    setVault={setVault}
                />
            )}

            {/* Delete Dialog */}
            {showDeleteDialog && itemToDelete && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 px-4">
                    <div className="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">

                        <h2 className="text-lg font-semibold text-slate-900">
                            Delete "{itemToDelete.title}"?
                        </h2>

                        <p className="mt-3 text-sm leading-6 text-slate-600">
                            This will permanently delete this item from the vault.
                            This action cannot be undone.
                        </p>

                        <div className="mt-6 flex justify-end gap-2">
                            <button
                                className="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"
                                onClick={() => {
                                    setShowDeleteDialog(false);
                                    setItemToDelete(null);
                                }}
                            > Cancel </button>

                            <button
                                className="rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700"
                                onClick={handleDeleteItem}
                            > Delete Item </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}

export default Vault;
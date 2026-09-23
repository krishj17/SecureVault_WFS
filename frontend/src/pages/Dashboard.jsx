import { useEffect, useState } from "react";
import apiRequest from "../services/api";
import VaultCard from "../components/vaultCard";
import VaultManager from "../components/VaultManager";

function Dashboard() {
    const [vaults, setVaults] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");
    // Edit vault
    const [managingVault, setManagingVault] = useState(null);
    const [showVaultManager, setShowVaultManager] = useState(false);
    // Delete vault
    const [vaultToDelete, setVaultToDelete] = useState(null); // vault object of vault to delete
    const [showDeleteDialog, setShowDeleteDialog] = useState(false); // opens delete dialog box 
    
    const fetchVaults = async () => {
        try {
            setError("");
            const data = await apiRequest("/api/vault");
            setVaults(data.vaults || []);
        } catch (error) {
            setError(error.message);
        } finally {
            setLoading(false);
        }
    };

    const deleteVault = async () => {
        try {
            setError("");
            await apiRequest(`/api/vault/delete/${vaultToDelete._id}`, {
                method: "DELETE"
            });
            setVaults((curr) => curr.filter((v) => v._id !== vaultToDelete._id)); // delete vault from context.
            setShowDeleteDialog(false);
            setVaultToDelete(null);
        } catch (err) {
            setError(err.message);
        }
    }

    useEffect(() => {
        (function fetchVaultData(){
            fetchVaults();
        })();
    }, []);


    if (loading) {
        return (
            <div className="min-h-[calc(100vh-64px)] py-10">
                <div className="container">
                    <p className="text-center text-sm text-slate-500">
                        Loading your vaults...
                    </p>
                </div>
            </div>
        );
    }

    return (
        <div className="min-h-[calc(100vh-64px)] py-8 sm:py-10">
            <div className="container">

                <div className="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between mb-8">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wide text-blue-600 mb-1">Your vaults</p>
                        <h1 className="text-3xl font-semibold text-slate-900">Dashboard</h1>
                        <p className="mt-2 text-sm text-slate-500">
                            Manage your digital legacy vaults and keep them active.
                        </p>
                    </div>

                    <button className="btn btn-primary" title="Vault creation will be available with the Vault page"
                        onClick={() => {
                            setManagingVault(null);
                            setShowVaultManager(true);
                        }}
                    > + Create Vault </button>
                </div>
                
                {/* Vault Error Handling */}
                {error && (
                    <div className="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        {error}
                    </div>
                )}
                
                {/* Vault Cards Section */}
                {vaults.length === 0 
                ? (
                    <div className="card mx-auto max-w-xl px-6 py-12 text-center">
                        <div className="mx-auto mb-4 flex h-11 w-11 items-center justify-center rounded-lg bg-blue-50 text-xl text-blue-600">
                            +
                        </div>
                        <h2 className="text-xl font-semibold text-slate-900">No vaults yet</h2>
                        <p className="mx-auto mt-2 mb-6 max-w-md text-sm leading-6 text-slate-500">
                            Create your first vault to start storing important
                            digital legacy information.
                        </p>
                        <button className="btn btn-primary" title="Vault creation will be available with the Vault page"
                            onClick={() => {
                                setManagingVault(null);
                                setShowVaultManager(true);
                            }}
                        >
                            Create Your First Vault
                        </button>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                        { vaults.map((vault) => (
                            <VaultCard
                                key={vault._id}
                                vault={vault}
                                setError={setError}
                                setVaults={setVaults}
                                onEdit={(vault) => {
                                    setManagingVault(vault);
                                    setShowVaultManager(true);
                                }}
                                onDelete={(vault) => {
                                    setVaultToDelete(vault);
                                    setShowDeleteDialog(true);
                                }}
                            />
                        )) }
                    </div>
                )}
            </div>
        
            {/* Vault manager dialogue box. */}
            {showVaultManager && (
                <VaultManager
                    vault={managingVault}
                    onClose={() => {
                        setShowVaultManager(false);
                        setManagingVault(null);
                    }}
                    setVaults={setVaults}
                />
            )}

            {/* Delete dialog box. */}
            {showDeleteDialog && vaultToDelete && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 px-4">
                    <div className="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">

                        <h2 className="text-lg font-semibold text-slate-900">
                            Delete "{vaultToDelete.name}"?
                        </h2>

                        <p className="mt-3 text-sm leading-6 text-slate-600">
                            This will permanently delete the vault and all of its stored
                            information. This action cannot be undone.
                        </p>

                        <p className="mt-3 text-sm leading-6 text-rose-600">
                            If this vault has been released, its recipients will no longer
                            be able to access the vault information.
                        </p>

                        <div className="mt-6 flex justify-end gap-2">
                            <button className="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"
                                onClick={() => {
                                    setShowDeleteDialog(false);
                                    setVaultToDelete(null);
                                }}
                            > Cancel </button>

                            <button className="rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700"
                                onClick={deleteVault}
                            > Delete Vault </button>
                        </div>
                    </div>
                </div>
            )}

        </div>
    );
}

export default Dashboard;
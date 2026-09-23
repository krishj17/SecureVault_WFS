import { useState } from "react";
import apiRequest from "../services/api";

function VaultItemManager({ vaultId, item, onClose, setVault }) {
    const isEditing = Boolean(item);

    const [title, setTitle] = useState(item?.title || "");
    const [content, setContent] = useState(item?.content || "");
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState("");

    const handleSubmit = async () => {
        try {
            setLoading(true);
            setError("");

            const body = {
                title: title.trim(),
                content: content.trim(),
            };

            const data = isEditing
                ? await apiRequest(`/api/vault/${vaultId}/item/${item._id}`, {
                    method: "PUT",
                    body: JSON.stringify(body),
                })
                : await apiRequest(`/api/vault/${vaultId}/item/create`, {
                    method: "POST",
                    body: JSON.stringify(body),
                });

            if (isEditing) {
                setVault((curr) => ({
                    ...curr,
                    items: curr.items.map((currItem) =>
                        currItem._id === item._id ? data.item : currItem
                    )
                }));
            } else {
                setVault((curr) => ({
                    ...curr,
                    items: [...(curr.items || []), data.item]
                }));
            }

            onClose();
        } catch (err) {
            setError(err.message);
        } finally {
            setLoading(false);
        };
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 px-4">
            <div className="w-full max-w-lg rounded-xl bg-white shadow-xl">

                {/* Header */}
                <div className="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 className="text-lg font-semibold text-slate-900">
                            {isEditing ? "Edit Item" : "Add Item"}
                        </h2>
                    </div>

                    <button
                        type="button"
                        className="text-xl leading-none text-slate-400 hover:text-slate-700"
                        onClick={onClose}
                    >
                        ×
                    </button>
                </div>

                <div className="space-y-4 px-5 py-5">

                    {error && (
                        <div className="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                            {error}
                        </div>
                    )}

                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">
                            Title
                        </label>

                        <input
                            type="text"
                            className="input"
                            required
                            value={title}
                            onChange={(e) => setTitle(e.target.value)}
                            placeholder="e.g. Important Documents"
                        />
                    </div>

                    <div>
                        <label className="mb-1 block text-sm font-medium text-slate-700">
                            Content
                        </label>

                        <textarea
                            className="input min-h-40 resize-y"
                            required
                            value={content}
                            onChange={(e) => setContent(e.target.value)}
                            placeholder="Enter the information you want to store..."
                        />
                    </div>

                    <div className="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            className="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"
                            onClick={onClose}
                        >
                            Cancel
                        </button>

                        <button
                            type="button"
                            className="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                            onClick={handleSubmit}
                            disabled={loading}
                        >
                            {
                                loading
                                ? isEditing ? "Saving..." : "Adding..."
                                : isEditing ? "Save Changes" : "Add Item"
                            }
                        </button>
                    </div>

                </div>
            </div>
        </div>
    );
}

export default VaultItemManager;
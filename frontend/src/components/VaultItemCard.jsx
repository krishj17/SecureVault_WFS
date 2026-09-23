
function VaultItemCard({ vault, item, setManagingItem, setShowItemManager, setItemToDelete, setShowDeleteDialog }) {
    return (
        <div className="flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            {/* Item Header */}
            <div className="flex items-start justify-between gap-3">
                <h2 className="text-lg font-semibold text-slate-900">
                    {item.title}
                </h2>

                {vault.status !== "released" && (
                    <div className="flex gap-2">
                        <button
                            className="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50"
                            onClick={() => {
                                setManagingItem(item);
                                setShowItemManager(true);
                            }}
                        >
                            Edit
                        </button>

                        <button
                            className="rounded-md border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50"
                            onClick={() => {
                                setItemToDelete(item);
                                setShowDeleteDialog(true);
                            }}
                        >
                            Delete
                        </button>
                    </div>
                )}
            </div>

            {/* Item Content */}
            <div className="rounded-lg bg-slate-50 p-4">
                <p className="whitespace-pre-wrap text-sm leading-6 text-slate-700">
                    {item.content}
                </p>
            </div>
        </div>
    );
}

export default VaultItemCard;

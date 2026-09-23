import Navbar from "./Navbar";

function Layout({ children }) {
    return (
        <div className="page min-h-screen">
            <Navbar />

            <main>
                {children}
            </main>
        </div>
    );
}

export default Layout;
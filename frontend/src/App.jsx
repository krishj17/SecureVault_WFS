import { BrowserRouter } from "react-router"
import AppRoutes from "./routes/AppRoutes"
import { AuthProvider } from "./context/AuthProvider"
import Layout from "./components/Layout"

function App() {
    return (
        <BrowserRouter>
            <AuthProvider>
                <Layout>
                    <AppRoutes />
                </Layout>
            </AuthProvider>
        </BrowserRouter>
    )
}

export default App

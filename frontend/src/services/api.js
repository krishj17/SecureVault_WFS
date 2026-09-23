const API_BASE_URL = import.meta.env.VITE_API_BASE_URL;


async function apiRequest(endpoint, options = {}) {
    // Construct fetch request and send.
    const response = await fetch(`${API_BASE_URL}${endpoint}`, {
        ...options, 
        headers: {
            "Content-Type": "application/json",
            ...options.headers,
        }, 
        credentials: "include"
    });
    const data = await response.json();

    if (!response.ok) {

        throw new Error(data.message || data.errors || "Something went wrong");
    }

    // Return fetch request response back.
    return data;
}

export default apiRequest;
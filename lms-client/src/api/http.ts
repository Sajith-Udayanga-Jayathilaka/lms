import axios from "axios";

export const AUTH_TOKEN_KEY = "lms_token";

const http = axios.create({
  baseURL: "http://127.0.0.1:8000/api",
  withCredentials: true
});

http.interceptors.request.use((config) => {
  const token = localStorage.getItem(AUTH_TOKEN_KEY)

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

export default http;
import http from "./http"
import type { AuthUser } from "../types/auth"

export interface LoginData {
  email: string
  password: string
}

export interface LoginResponse {
  data: {
    token: string
    user: AuthUser
  }
}

export const login = (data: LoginData) => {
  return http.post<LoginResponse>("/login", data)
}

export const logout = () => {
  return http.post("/logout")
}

export const getUser = () => {
  return http.get("/user")
}
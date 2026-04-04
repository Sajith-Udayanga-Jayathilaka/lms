export interface Role {
  id: number
  name: string
  label: string
}

export interface Permission {
  id: number
  name: string
  label: string
}

export interface RoleWithPermissions extends Role {
  permissions: Permission[]
}

export interface ManagedUser {
  id: number
  name: string
  email: string
  is_active: boolean
  roles: Role[]
}

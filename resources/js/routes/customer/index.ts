import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import loginDf2c2a from './login'
import register702019 from './register'
import auth from './auth'
import profile937a89 from './profile'
import orders from './orders'
/**
* @see \App\Http\Controllers\Customer\AuthController::login
 * @see app/Http/Controllers/Customer/AuthController.php:18
 * @route '/customer/login'
 */
export const login = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: login.url(options),
    method: 'get',
})

login.definition = {
    methods: ["get","head"],
    url: '/customer/login',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Customer\AuthController::login
 * @see app/Http/Controllers/Customer/AuthController.php:18
 * @route '/customer/login'
 */
login.url = (options?: RouteQueryOptions) => {
    return login.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Customer\AuthController::login
 * @see app/Http/Controllers/Customer/AuthController.php:18
 * @route '/customer/login'
 */
login.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: login.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Customer\AuthController::login
 * @see app/Http/Controllers/Customer/AuthController.php:18
 * @route '/customer/login'
 */
login.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: login.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Customer\AuthController::login
 * @see app/Http/Controllers/Customer/AuthController.php:18
 * @route '/customer/login'
 */
    const loginForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: login.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Customer\AuthController::login
 * @see app/Http/Controllers/Customer/AuthController.php:18
 * @route '/customer/login'
 */
        loginForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: login.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Customer\AuthController::login
 * @see app/Http/Controllers/Customer/AuthController.php:18
 * @route '/customer/login'
 */
        loginForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: login.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    login.form = loginForm
/**
* @see \App\Http\Controllers\Customer\AuthController::register
 * @see app/Http/Controllers/Customer/AuthController.php:50
 * @route '/customer/register'
 */
export const register = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: register.url(options),
    method: 'get',
})

register.definition = {
    methods: ["get","head"],
    url: '/customer/register',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Customer\AuthController::register
 * @see app/Http/Controllers/Customer/AuthController.php:50
 * @route '/customer/register'
 */
register.url = (options?: RouteQueryOptions) => {
    return register.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Customer\AuthController::register
 * @see app/Http/Controllers/Customer/AuthController.php:50
 * @route '/customer/register'
 */
register.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: register.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Customer\AuthController::register
 * @see app/Http/Controllers/Customer/AuthController.php:50
 * @route '/customer/register'
 */
register.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: register.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Customer\AuthController::register
 * @see app/Http/Controllers/Customer/AuthController.php:50
 * @route '/customer/register'
 */
    const registerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: register.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Customer\AuthController::register
 * @see app/Http/Controllers/Customer/AuthController.php:50
 * @route '/customer/register'
 */
        registerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: register.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Customer\AuthController::register
 * @see app/Http/Controllers/Customer/AuthController.php:50
 * @route '/customer/register'
 */
        registerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: register.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    register.form = registerForm
/**
* @see \App\Http\Controllers\Customer\ProfileController::profile
 * @see app/Http/Controllers/Customer/ProfileController.php:15
 * @route '/customer/profile'
 */
export const profile = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profile.url(options),
    method: 'get',
})

profile.definition = {
    methods: ["get","head"],
    url: '/customer/profile',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Customer\ProfileController::profile
 * @see app/Http/Controllers/Customer/ProfileController.php:15
 * @route '/customer/profile'
 */
profile.url = (options?: RouteQueryOptions) => {
    return profile.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Customer\ProfileController::profile
 * @see app/Http/Controllers/Customer/ProfileController.php:15
 * @route '/customer/profile'
 */
profile.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profile.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Customer\ProfileController::profile
 * @see app/Http/Controllers/Customer/ProfileController.php:15
 * @route '/customer/profile'
 */
profile.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: profile.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Customer\ProfileController::profile
 * @see app/Http/Controllers/Customer/ProfileController.php:15
 * @route '/customer/profile'
 */
    const profileForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: profile.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Customer\ProfileController::profile
 * @see app/Http/Controllers/Customer/ProfileController.php:15
 * @route '/customer/profile'
 */
        profileForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: profile.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Customer\ProfileController::profile
 * @see app/Http/Controllers/Customer/ProfileController.php:15
 * @route '/customer/profile'
 */
        profileForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: profile.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    profile.form = profileForm
/**
* @see \App\Http\Controllers\Customer\AuthController::logout
 * @see app/Http/Controllers/Customer/AuthController.php:70
 * @route '/customer/logout'
 */
export const logout = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: logout.url(options),
    method: 'post',
})

logout.definition = {
    methods: ["post"],
    url: '/customer/logout',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Customer\AuthController::logout
 * @see app/Http/Controllers/Customer/AuthController.php:70
 * @route '/customer/logout'
 */
logout.url = (options?: RouteQueryOptions) => {
    return logout.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Customer\AuthController::logout
 * @see app/Http/Controllers/Customer/AuthController.php:70
 * @route '/customer/logout'
 */
logout.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: logout.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Customer\AuthController::logout
 * @see app/Http/Controllers/Customer/AuthController.php:70
 * @route '/customer/logout'
 */
    const logoutForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: logout.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Customer\AuthController::logout
 * @see app/Http/Controllers/Customer/AuthController.php:70
 * @route '/customer/logout'
 */
        logoutForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: logout.url(options),
            method: 'post',
        })
    
    logout.form = logoutForm
const customer = {
    login: Object.assign(login, loginDf2c2a),
register: Object.assign(register, register702019),
auth: Object.assign(auth, auth),
profile: Object.assign(profile, profile937a89),
orders: Object.assign(orders, orders),
logout: Object.assign(logout, logout),
}

export default customer
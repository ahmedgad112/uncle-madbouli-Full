import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Customer\AuthController::store
 * @see app/Http/Controllers/Customer/AuthController.php:66
 * @route '/customer/register'
 */
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/customer/register',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Customer\AuthController::store
 * @see app/Http/Controllers/Customer/AuthController.php:66
 * @route '/customer/register'
 */
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Customer\AuthController::store
 * @see app/Http/Controllers/Customer/AuthController.php:66
 * @route '/customer/register'
 */
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Customer\AuthController::store
 * @see app/Http/Controllers/Customer/AuthController.php:66
 * @route '/customer/register'
 */
    const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Customer\AuthController::store
 * @see app/Http/Controllers/Customer/AuthController.php:66
 * @route '/customer/register'
 */
        storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(options),
            method: 'post',
        })
    
    store.form = storeForm
const register = {
    store: Object.assign(store, store),
}

export default register
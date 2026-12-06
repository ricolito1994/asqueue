export type HTTPMethod =  'get' | 'post' | 'patch' | 'put' | 'delete';

export interface HTTPEnpointType <T = HTTPMethod> {    
    endpoint    : string,
    req         : T
}
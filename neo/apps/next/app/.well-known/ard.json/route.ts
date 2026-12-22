import { discoveryResponse } from '../../../lib/discovery-response';

export function GET(request: Request): Promise<Response> {
    return discoveryResponse(request, 'manifest');
}

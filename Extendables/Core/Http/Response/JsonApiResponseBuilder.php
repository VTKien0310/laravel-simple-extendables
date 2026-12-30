<?php

namespace App\Extendables\Core\Http\Response;

use App\Extendables\Core\Utils\BoolIntValueEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Symfony\Component\HttpFoundation\Response;

class JsonApiResponseBuilder implements ResponseBuilder
{
    /**
     * @inheritDoc
     */
    function responseSuccess(mixed $data): JsonResponse
    {
        return $this->makeSuccessResponse($data);
    }

    /**
     * @param  mixed  $data
     * @param  int  $statusCode
     * @return JsonResponse
     */
    private function makeSuccessResponse(mixed $data, int $statusCode = Response::HTTP_OK): JsonResponse
    {
        $baseResponse = $this->baseSuccessResponse($statusCode);

        if ($data instanceof JsonResource) {
            return $data->additional($baseResponse)->response()->setStatusCode($statusCode);
        }

        return response()->json(array_merge($baseResponse, ['data' => $data]), $statusCode);
    }

    /**
     * @param  int  $statusCode
     * @return array
     */
    private function baseSuccessResponse(int $statusCode = Response::HTTP_OK): array
    {
        return [
            'status' => $statusCode,
            'success' => BoolIntValueEnum::TRUE->value,
        ];
    }

    /**
     * @inheritDoc
     */
    function responseCreated(mixed $data): JsonResponse
    {
        return $this->makeSuccessResponse($data, Response::HTTP_CREATED);
    }

    /**
     * {@inheritDoc}
     */
    public function responseAccepted(mixed $data = null): JsonResponse
    {
        return $this->makeSuccessResponse($data, Response::HTTP_ACCEPTED);
    }

    /**
     * @inheritDoc
     */
    function responseNoContent(): JsonResponse
    {
        return $this->makeSuccessResponse(null);
    }

    /**
     * @inheritDoc
     */
    function responseNotFound(string $errorCode, ?string $message = null): JsonResponse
    {
        return $this->makeErrorResponse($errorCode, $message, Response::HTTP_NOT_FOUND);
    }

    public function makeErrorResponseData(string $errorCode, ?string $message, int $statusCode): array
    {
        return [
            'status' => $statusCode,
            'success' => BoolIntValueEnum::FALSE->value,
            'error' => [
                'code' => $errorCode,
                'message' => $message,
            ],
        ];
    }

    /**
     * @param  string  $errorCode
     * @param  string|null  $message
     * @param  int  $statusCode
     * @return JsonResponse
     */
    private function makeErrorResponse(
        string $errorCode,
        ?string $message,
        int $statusCode = Response::HTTP_BAD_REQUEST
    ): JsonResponse {
        return response()->json(
            $this->makeErrorResponseData($errorCode, $message, $statusCode),
            $statusCode
        );
    }

    /**
     * @inheritDoc
     */
    function responseBadRequest(string $errorCode, ?string $message = null): JsonResponse
    {
        return $this->makeErrorResponse($errorCode, $message);
    }

    /**
     * @inheritDoc
     */
    function responseForbidden(string $errorCode, ?string $message = null): JsonResponse
    {
        return $this->makeErrorResponse($errorCode, $message, Response::HTTP_FORBIDDEN);
    }

    /**
     * @inheritDoc
     */
    function responseUnauthorized(string $errorCode, ?string $message = null): JsonResponse
    {
        return $this->makeErrorResponse($errorCode, $message, Response::HTTP_UNAUTHORIZED);
    }

    /**
     * @inheritDoc
     */
    function responseUnknownError(string $errorCode, ?string $message = null): JsonResponse
    {
        return $this->makeErrorResponse($errorCode, $message, Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    /**
     * {@inheritDoc}
     */
    public function responseTooManyRequests(string $errorCode, ?string $message = null): JsonResponse
    {
        return $this->makeErrorResponse($errorCode, $message, Response::HTTP_TOO_MANY_REQUESTS);
    }

    /**
     * {@inheritDoc}
     */
    public function responseGone(string $errorCode, ?string $message = null): JsonResponse
    {
        return $this->makeErrorResponse($errorCode, $message, Response::HTTP_GONE);
    }

    /**
     * {@inheritDoc}
     */
    public function responseConflict(string $errorCode, ?string $message = null): JsonResponse
    {
        return $this->makeErrorResponse($errorCode, $message, Response::HTTP_CONFLICT);
    }
}

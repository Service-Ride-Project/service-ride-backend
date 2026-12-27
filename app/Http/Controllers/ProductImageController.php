<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesCatalogRequests;
use App\Http\Requests\ProductImageStoreRequest;
use App\Http\Resources\ProductImageResource;
use App\Services\ProductService;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Picture upload and removal for a business's products.
 */
class ProductImageController extends Controller
{
    use HandlesCatalogRequests;

    public function __construct(
        private ProductService $products,
    ) {
    }

    /**
     * Upload a picture for one of the business's products.
     *
     * @param ProductImageStoreRequest $request Image file and optional primary flag.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param int $product Product id from the path.
     * @return JsonResponse 201 with the stored picture; 404 unknown product.
     */
    #[OpenApiResponse(201, 'Picture stored and attached to the product.', type: 'array{message: string, data: ProductImageResource}')]
    #[OpenApiResponse(422, 'The file is missing, not a jpg, png or webp image, or larger than 2 MB.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such product exists for this business.', type: 'array{message: string}')]
    #[OpenApiResponse(500, 'Server error; the picture was not kept. Safe to retry.', type: 'array{message: string}')]
    public function store(ProductImageStoreRequest $request, string $slug, int $product): JsonResponse
    {
        $found = $this->products->findOwned($product, $this->business($request));

        if ($found === null) {
            return $this->errorResponse('catalog.product.not_found', Response::HTTP_NOT_FOUND);
        }

        $image = $this->products->addImage(
            $found,
            $request->file('image'),
            $request->boolean('is_primary'),
            $request->user()->id,
        );

        return $this->itemResponse($request, 'catalog.product.image_uploaded', ProductImageResource::make($image), Response::HTTP_CREATED);
    }

    /**
     * Remove a picture from one of the business's products.
     *
     * @param Request $request Authenticated staff member.
     * @param string $slug Business slug from the path (resolved by the route guard).
     * @param int $product Product id from the path.
     * @param int $image Picture id from the path.
     * @return JsonResponse 200 once the picture is removed; 404 when product or picture is unknown.
     */
    #[OpenApiResponse(200, 'The picture was removed from the product.', type: 'array{message: string}')]
    #[OpenApiResponse(404, 'No such picture exists on this product.', type: 'array{message: string}')]
    public function destroy(Request $request, string $slug, int $product, int $image): JsonResponse
    {
        $found = $this->products->findOwned($product, $this->business($request));

        if ($found === null) {
            return $this->errorResponse('catalog.product.not_found', Response::HTTP_NOT_FOUND);
        }

        $target = $this->products->findImage($found, $image);

        if ($target === null) {
            return $this->errorResponse('catalog.product.image_not_found', Response::HTTP_NOT_FOUND);
        }

        $this->products->removeImage($target);

        return $this->itemResponse($request, 'catalog.product.image_deleted');
    }
}

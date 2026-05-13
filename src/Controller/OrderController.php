<?php
namespace App\Controller;

use App\Enum\ItemStatus;
use App\Enum\OrderStatus;
use App\Exception\HttpException;
use App\Mapper\OrderMapper;
use App\Service\OrderItemServicesInterface;
use App\Service\OrderServiceInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/order', name: 'order')]
class OrderController extends AbstractController
{
    public function __construct(
        private OrderServiceInterface $orderService,
        private OrderItemServicesInterface $orderItemService,
        private ValidatorInterface $validator,
    ){}
    
    //==============================================//
    //            Client Methods Bellow
    //=============================================//
    #[IsGranted('ROLE_CLIENT')]
    #[Route('', name: 'get_orders', methods: ['GET'])]
    public function getOrders(Request $request): Response
    {
        try{
            $userId =(int) $this->getUser()->getUserIdentifier();
            $page = (int) $request->query->get('page', 1);
            $orders = $this->orderService->getOrders($userId, $page);
            
            $totalOrders = $this->orderService->countOrdersByUserId($userId);
            $totalPages = (int) ceil($totalOrders / 10);
            if ($page > $totalPages && $totalPages < 0) {
                throw new HttpException('Page not found', Response::HTTP_NOT_FOUND);
            }
            return $this->json([
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_orders' => $totalOrders,
                'orders' => $orders,
            ]);
        } catch (HttpException $e) {
            return $this->json(['message' => $e->getMessage()], $e->getStatus());
        } catch (\Exception $e) {
            return $this->json(['message' => $e->getMessage()], $e->getCode());
        }
    }

    #[IsGranted('ROLE_CLIENT')]
    #[Route('/statistics', name: 'statistics', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function getOrderItemsStatistics()
    {
        $userId = (int) $this->getUser()->getUserIdentifier();
        $array = $this->orderService->getClientStatistics($userId);
        return $this->json($array);
    }

    #[IsGranted('ROLE_CLIENT')]
    #[Route('/{id}', name: 'get_order', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function getOrder(int $id): Response
    {
        try {
            $userId = (int) $this->getUser()->getUserIdentifier();
            $array = $this->orderService->getOrder($id, $userId);
            
            return $this->json($array[0]);
    
        } catch (HttpException $e) {
            return $this->json(['message' => $e->getMessage()], $e->getStatus());
        } catch (\Exception $e) {
            return $this->json(['message' => $e->getMessage()], $e->getCode());
        }
    }

    #[IsGranted('ROLE_CLIENT')]
    #[Route('/add', name: 'add_order', methods: ['POST'])]
    public function saveOrder(Request $request): Response
    {
        try {
            
            $userId = (int) $this->getUser()->getUserIdentifier();
            $data = json_decode($request->getContent(), true);

            $dto = OrderMapper::cartToDto($data);
            
            
            $errors = $this->validator->validate($dto);
            
            if (count($errors) > 0) {
                return $this->json($errors, 422);
            }
            
            // The service handles everything: order + items + stock + total
            $this->orderService->placeOrder($userId, $dto);

            return $this->json(['message' => 'Order added successfully']);
        }catch ( HttpException $e) {
            return $this->json(['message' => $e->getMessage()], $e->getStatus());
        } catch (\Exception $e) {
            return $this->json(['message' => $e->getMessage()], 500);
            /*return $this->json([
                'message' => $e->getMessage()
            ], $e->getCode() ?: 500);*/
        }
    }

    #[IsGranted('ROLE_CLIENT')]
    #[Route('/{orderId}/cancel', name: 'cancel_order', methods: ['PUT'], requirements: ['orderId' => '\d+'])]
    public function cancelOrder( int $orderId): Response
    {
        try {

            $userId = (int) $this->getUser()->getUserIdentifier();
            $this->orderService->cancelOrder($orderId, $userId);
            return $this->json(['message' => 'Order cancelled successfully']);

        } catch (HttpException $e) {
            return $this->json(['message' => $e->getMessage()], $e->getStatus());
        } catch (\Exception $e) {
            return $this->json([
                'message' => $e->getMessage()
            ], $e->getCode());
        }
    }

    #[IsGranted('ROLE_CLIENT')]
    #[Route('/items/statistics', name: 'order_items_statistics', methods: ['GET'])]
    public function getClientOrderItemsStatistics(Request $request): Response
    {
        $userId = (int) $this->getUser()->getUserIdentifier();
        $array = $this->orderItemService->getClientStatistics($userId);
        return $this->json($array);
    }

    #[IsGranted('ROLE_CLIENT')]
    #[Route('/{orderId}/items/{orderItemId}/cancel', name: 'cancel_order_item', methods: ['PUT'], requirements: ['orderItemId' => '\d+', 'orderId' => '\d+'])]
    public function cancelOrderItem(int $orderId , int $orderItemId): Response
    {
        try {
            $userId = (int) $this->getUser()->getUserIdentifier();

            $this->orderService->cancelOrderItem($orderId, $orderItemId, $userId);

            // refund function will be here//

            return $this->json(['message' => 'Order item cancelled successfully']);

        } catch (HttpException $e) {
            return $this->json(['message' => $e->getMessage()], $e->getStatus());

        } catch (\Exception $e) {
            return $this->json([
                'message' => $e->getMessage()
            ], $e->getCode());
        }
    }

    //==============================================//
    //           Freelancer Methods Bellow          //
    //==============================================//

    #[IsGranted('ROLE_FREELANCER')]
    #[Route('/freelancer/items/request', name: 'get_orders_requests', methods: ['GET'])]
    public function getOrdersOfMyItems(Request $request)
    {
        $sellerId = (int) $this->getUser()->getUserIdentifier();
        $status = $request->query->get('status');
        $search = $request->query->get('search'); // search
        $page = (int)$request->query->get('page', 1);
        
        $items = $this->orderItemService->getOrderItemsBySellerId($sellerId, $status, $search, $page);
        
        return $this->json($items);
    }

    #[IsGranted('ROLE_FREELANCER')]
    #[Route('/freelancer/items/request/{id}', name: 'get_orders_of_my_items_by_user', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function getOrderItemOfUser(int $id)
    {
        $sellerId = (int) $this->getUser()->getUserIdentifier();
        $items = $this->orderItemService->getOrderItemBySellerId($id, $sellerId);
        
        return $this->json($items);
    }

    #[IsGranted('ROLE_FREELANCER')]
    #[Route('/freelancer/items/statistics', methods: ['GET'])]
    public function statistics()
    {
        $userId = (int) $this->getUser()->getUserIdentifier();
        $data = $this->orderItemService->getSellerStatistics($userId);

        return $this->json($data);
    }



    #[IsGranted('ROLE_FREELANCER')]
    #[Route('/freelancer/{orderId}/items/request/{id}/accept', name: 'accept_order_item_by_freelancer', methods: ['PUT'], requirements: ['id' => '\d+', 'orderId' => '\d+'])]
    public function acceptOrderItemByFreelancer(int $id, int $orderId) : Response
    {
        try {
            $userId = (int) $this->getUser()->getUserIdentifier();
            $this->orderItemService->modifyOrderItemStatus($orderId, $id, $userId, ItemStatus::PROCESSING);

            $count = $this->orderItemService->countTheNumberOfItemsInOrder($orderId);
            $countAccepted = $this->orderItemService->countTheNumberOfItemsInOrderByStatus($orderId, ItemStatus::PROCESSING);
            if($count == $countAccepted){
                $this->orderService->modifyOrderStatus($orderId, OrderStatus::PROCESSING);
            }
            return $this->json(['message' => 'Request is accepted successfully']);
        
        } catch (HttpException $e) {
            return $this->json(['message' => $e->getMessage()], $e->getStatus());
        } catch (\Exception $e) {
            return $this->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }

    #[IsGranted('ROLE_FREELANCER')]
    #[Route('/freelancer/{orderId}/items/request/{id}/reject', name: 'reject_order_item_by_freelancer', methods: ['PUT'], requirements: ['itemId' => '\d+'])]
    public function rejectOrderItemByFreelancer(int $id, int $orderId) : Response
    {
        try {
            $userId = (int) $this->getUser()->getUserIdentifier();
            $this->orderItemService->modifyOrderItemStatus($orderId, $id, $userId, ItemStatus::REJECTED);

            $count = $this->orderItemService->countTheNumberOfItemsInOrder($orderId);
            $countAccepted = $this->orderItemService->countTheNumberOfItemsInOrderByStatus($orderId, ItemStatus::REJECTED);
            if($count == $countAccepted){
                $this->orderService->modifyOrderStatus($orderId, OrderStatus::CANCELLED);
            }

            // refund function is here //

            return $this->json(['message' => 'Request is rejected successfully']);
        
        } catch (HttpException $e) {
            return $this->json(['message' => $e->getMessage()], $e->getStatus());
        } catch (\Exception $e) {
            return $this->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    #[IsGranted('ROLE_FREELANCER')]
    #[Route('/freelancer/{orderId}/items/request/{id}/completed', name: 'completed_order_item_by_freelancer', methods: ['PUT'], requirements: ['itemId' => '\d+'])]
    public function complitedOrderItemByFreelancer(int $id, int $orderId) : Response
    {

        try {
            $userId = (int) $this->getUser()->getUserIdentifier();
            $this->orderItemService->modifyOrderItemStatusWithCondition($orderId, $id, $userId, ItemStatus::COMPLITED, ItemStatus::PROCESSING);

            $count = $this->orderItemService->countTheNumberOfItemsInOrder($orderId);
            $countProgress = $this->orderItemService->countTheNumberOfItemsInOrderByStatus($orderId, ItemStatus::PROCESSING);
            if($count == $countProgress){
                $this->orderService->modifyOrderStatus($orderId, OrderStatus::COMPLITED);
            }
            return $this->json(['message' => 'the request is in process']);
        
        } catch (HttpException $e) {
            return $this->json(['message' => $e->getMessage()], $e->getStatus());
        } catch (\Exception $e) {
            return $this->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }

    #[IsGranted('ROLE_FREELANCER')]
    #[Route('/freelancer/graphstats', name: 'get_graph_stats', methods: ['GET'])]
    public function getGraphStats(Request $request) : Response
    {
        try {
            $userId = (int) $this->getUser()->getUserIdentifier();
            $year = $request->query->get('year');
            $data = $this->orderItemService->getGraphData($userId, $year);
            return $this->json($data);
        
        } catch (HttpException $e) {
            return $this->json(['message' => $e->getMessage()], $e->getStatus());
        } catch (\Exception $e) {
            return $this->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }

    //==============================================//
    //             Admin Methods Bellow         
    //==============================================//

    #[IsGranted('ROLE_ADMIN')]
    #[Route('/admin/order-items', name: 'get_all_order_items', methods: ['GET'])]
    public function getAllOrderItems(Request $request) : Response
    {
        $userId = (int) $request->query->get('userId');
        $status = $request->query->get('status');
        $freelancerId = (int) $request->query->get('freelancerId');
        $itemId = (int) $request->query->get('itemId');
        $itemName = $request->query->get('itemName');
        $page = (int) $request->query->get('page', 1);

        $orders = $this->orderItemService->getAllOrderItems($userId, $status, $freelancerId, $itemId, $itemName, $page);
        return $this->json($orders);
    }

    #[IsGranted('ROLE_ADMIN')]
    #[Route('/admin/order-items/{id}', name: 'get_order_by_id', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function getOrderById(int $id) : Response
    {
        $order = $this->orderItemService->getOrderItemsWithAllDetailsById($id);
        return $this->json($order[0]);
    }
 
    #[IsGranted('ROLE_ADMIN')]
    #[Route('/admin/order-items/{id}/pay', name: 'pay_client', methods: ['PUT'], requirements: ['id' => '\d+'])]
    public function payTheFreelancer(int $id) : JsonResponse
    {
        $this->orderItemService->modifyOrderItemStatusById($id, ItemStatus::PAID);
        return $this->json(['message' => 'Order is paid successfully']);
    }

    #[IsGranted('ROLE_ADMIN')]
    #[Route('/admin/order-items/{id}/refund', name: 'prefund_client', methods: ['PUT'], requirements: ['id' => '\d+'])]
    public function refundTheClient(int $id) : JsonResponse
    {
        $this->orderItemService->modifyOrderItemStatusById($id, ItemStatus::REFUNDED);
        return $this->json(['message' => 'Order is refunded successfully']);
    }

    #[IsGranted('ROLE_ADMIN')]
    #[Route('/admin/order-items/statistics', name: 'admin_items_statistics', methods: ['GET'])]
    public function getAdminItemsStats()
    {
        $data = $this->orderItemService->getAdminStatistics();
        return $this->json($data);
    }

    #[IsGranted('ROLE_ADMIN')]
    #[Route('/admin/order-items/graphstats', name: 'admin_graph_stats', methods: ['GET'])]
    public function getAdminGraphStats(Request $request) : Response
    {
        try {
            $year = $request->query->get('year');
            $data = $this->orderItemService->getAdminGraph($year);
            return $this->json($data);
        
        } catch (HttpException $e) {
            return $this->json(['message' => $e->getMessage()], $e->getStatus());
        } catch (\Exception $e) {
            return $this->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }

}
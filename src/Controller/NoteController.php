<?php

namespace App\Controller;

use App\Entity\Note;
use App\DTO\CreateNoteRequest;
use App\Repository\NoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use OpenApi\Attributes as OA;

#[Route('/api/notes', name: 'api_notes_')]
class NoteController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private NoteRepository $noteRepository;
    private SerializerInterface $serializer;
    private ValidatorInterface $validator;

    public function __construct(
        EntityManagerInterface $entityManager,
        NoteRepository $noteRepository,
        SerializerInterface $serializer,
        ValidatorInterface $validator
    ) {
        $this->entityManager = $entityManager;
        $this->noteRepository = $noteRepository;
        $this->serializer = $serializer;
        $this->validator = $validator;
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        summary: 'Get all notes',
        description: 'Returns a list of all notes with optional search and sorting',
        parameters: [
            new OA\Parameter(
                name: 'search',
                description: 'Search text in title and content',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string')
            ),
            new OA\Parameter(
                name: 'sort',
                description: 'Sort field',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string', enum: ['createdAt'])
            ),
            new OA\Parameter(
                name: 'order',
                description: 'Sort order',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'])
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful operation',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(ref: '#/components/schemas/Note')
                )
            )
        ]
    )]
    public function list(Request $request): JsonResponse
    {
        $search = $request->query->get('search');
        $sort = $request->query->get('sort', 'createdAt');
        $order = $request->query->get('order', 'desc');

        $notes = $this->noteRepository->findAllWithSearchAndSort($search, $sort, $order);

        $data = $this->serializer->serialize($notes, 'json', ['groups' => 'note:read']);

        return new JsonResponse($data, Response::HTTP_OK, [], true);
    }

    #[Route('/{id}', name: 'get', methods: ['GET'])]
    #[OA\Get(
        summary: 'Get a single note',
        description: 'Returns a single note by ID',
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Note ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful operation',
                content: new OA\JsonContent(ref: '#/components/schemas/Note')
            ),
            new OA\Response(
                response: 404,
                description: 'Note not found'
            )
        ]
    )]
    public function get(int $id): JsonResponse
    {
        $note = $this->noteRepository->find($id);

        if (!$note) {
            return $this->json(['error' => 'Note not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($note, Response::HTTP_OK, [], ['groups' => 'note:read']);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[OA\Post(
        summary: 'Create a new note',
        description: 'Creates a new note with title and content',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'My Note'),
                    new OA\Property(property: 'content', type: 'string', example: 'Note content here...')
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Note created successfully',
                content: new OA\JsonContent(ref: '#/components/schemas/Note')
            ),
            new OA\Response(
                response: 400,
                description: 'Validation error'
            )
        ]
    )]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $note = new Note();
        $note->setTitle($data['title'] ?? '');
        $note->setContent($data['content'] ?? null);

        $errors = $this->validator->validate($note);

        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[$error->getPropertyPath()] = $error->getMessage();
            }
            return $this->json(['errors' => $errorMessages], Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->persist($note);
        $this->entityManager->flush();

        return $this->json($note, Response::HTTP_CREATED, [], ['groups' => 'note:read']);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Put(
        summary: 'Update a note',
        description: 'Updates an existing note',
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Note ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'Updated Note'),
                    new OA\Property(property: 'content', type: 'string', example: 'Updated content...')
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Note updated successfully',
                content: new OA\JsonContent(ref: '#/components/schemas/Note')
            ),
            new OA\Response(
                response: 400,
                description: 'Validation error'
            ),
            new OA\Response(
                response: 404,
                description: 'Note not found'
            )
        ]
    )]
    public function update(int $id, Request $request): JsonResponse
    {
        $note = $this->noteRepository->find($id);

        if (!$note) {
            return $this->json(['error' => 'Note not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        $note->setTitle($data['title'] ?? $note->getTitle());
        $note->setContent($data['content'] ?? $note->getContent());

        $errors = $this->validator->validate($note);

        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[$error->getPropertyPath()] = $error->getMessage();
            }
            return $this->json(['errors' => $errorMessages], Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->flush();

        return $this->json($note, Response::HTTP_OK, [], ['groups' => 'note:read']);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        summary: 'Delete a note',
        description: 'Deletes an existing note',
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Note ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: 'Note deleted successfully'
            ),
            new OA\Response(
                response: 404,
                description: 'Note not found'
            )
        ]
    )]
    public function delete(int $id): JsonResponse
    {
        $note = $this->noteRepository->find($id);

        if (!$note) {
            return $this->json(['error' => 'Note not found'], Response::HTTP_NOT_FOUND);
        }

        $this->entityManager->remove($note);
        $this->entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}

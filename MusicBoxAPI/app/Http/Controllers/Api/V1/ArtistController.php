<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use Illuminate\Http\Request;
use App\Http\Resources\Api\V1\ArtistResource;
use App\Http\Resources\Api\V1\AlbumResource;

/**
 * @OA\Tag(
 * name="Artists",
 * description="Endpoints pour la gestion des artistes"
 * )
 */
class ArtistController extends Controller
{
    /**
     * @OA\Get(
     * path="/api/v1/artists",
     * operationId="getArtistsList",
     * tags={"Artists"},
     * summary="Lister les artistes",
     * description="Retourne une liste paginée d'artistes avec option de filtre par genre musical.",
     * @OA\Parameter(
     * name="genre",
     * in="query",
     * description="Filtrer par genre musical (ex: Rock, Pop, Jazz).",
     * required=false,
     * @OA\Schema(type="string")
     * ),
     * @OA\Response(
     * response=200,
     * description="Opération réussie",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function index(Request $request)
    {
        $query = Artist::query();

        // Implémentation du filtre par genre
        if ($request->has('genre')) {
            $query->where('genre', 'like', '%' . $request->input('genre') . '%');
        }

        // Pagination par 10 éléments
        return ArtistResource::collection($query->paginate(10));
    }

    /**
     * @OA\Post(
     * path="/api/v1/artists",
     * operationId="storeArtist",
     * tags={"Artists"},
     * summary="Créer un nouvel artiste",
     * description="Crée un nouvel artiste et retourne ses données.",
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * required={"nom", "genre", "pays"},
     * @OA\Property(property="nom", type="string", example="Billie Eilish"),
     * @OA\Property(property="genre", type="string", example="Pop"),
     * @OA\Property(property="pays", type="string", example="USA")
     * )
     * ),
     * @OA\Response(
     * response=201,
     * description="Artiste créé avec succès",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'genre' => 'required|string|max:255',
            'pays' => 'required|string|max:255',
        ]);

        $artist = Artist::create($validated);

        return new ArtistResource($artist);
    }

    /**
     * @OA\Get(
     * path="/api/v1/artists/{id}",
     * operationId="getArtistById",
     * tags={"Artists"},
     * summary="Afficher un artiste",
     * description="Retourne les informations d'un artiste spécifique, y compris ses albums (Eager Loading).",
     * @OA\Parameter(
     * name="id",
     * description="ID de l'artiste",
     * required=true,
     * in="path",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Opération réussie",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function show(Artist $artist)
    {
        // Eager Loading des albums pour optimiser la requête
        $artist->load('albums');
        
        return new ArtistResource($artist);
    }

    /**
     * @OA\Put(
     * path="/api/v1/artists/{id}",
     * operationId="updateArtist",
     * tags={"Artists"},
     * summary="Mettre à jour un artiste",
     * description="Met à jour un artiste existant et retourne ses nouvelles données.",
     * @OA\Parameter(
     * name="id",
     * description="ID de l'artiste",
     * required=true,
     * in="path",
     * @OA\Schema(type="integer")
     * ),
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * @OA\Property(property="nom", type="string", example="Billie Eilish Pirate Baird O'Connell", nullable=true),
     * @OA\Property(property="genre", type="string", example="Pop/Electro", nullable=true),
     * @OA\Property(property="pays", type="string", example="USA", nullable=true)
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Opération réussie",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function update(Request $request, Artist $artist)
    {
        $validated = $request->validate([
            'nom' => 'sometimes|required|string|max:255',
            'genre' => 'sometimes|required|string|max:255',
            'pays' => 'sometimes|required|string|max:255',
        ]);

        $artist->update($validated);

        return new ArtistResource($artist);
    }

    /**
     * @OA\Delete(
     * path="/api/v1/artists/{id}",
     * operationId="deleteArtist",
     * tags={"Artists"},
     * summary="Supprimer un artiste",
     * description="Supprime un artiste de la base de données.",
     * @OA\Parameter(
     * name="id",
     * description="ID de l'artiste",
     * required=true,
     * in="path",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=204,
     * description="Opération réussie (pas de contenu)"
     * )
     * )
     */
    public function destroy(Artist $artist)
    {
        $artist->delete();

        return response()->noContent();
    }

    /**
     * @OA\Get(
     * path="/api/v1/artists/{id}/albums",
     * operationId="getArtistAlbums",
     * tags={"Artists"},
     * summary="Lister les albums d'un artiste",
     * description="Retourne la liste paginée des albums pour un artiste spécifique.",
     * @OA\Parameter(
     * name="id",
     * description="ID de l'artiste",
     * required=true,
     * in="path",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Opération réussie",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function albums(Artist $artist)
    {
        // Utilisation de la méthode albums() du modèle pour accéder à la relation, puis pagination
        return AlbumResource::collection($artist->albums()->paginate(10));
    }
}
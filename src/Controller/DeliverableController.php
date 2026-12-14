<?php

namespace App\Controller;

use App\Entity\Deliverable;
use App\Entity\DeliverableCategory;
use App\Security\Voter\ProjectVoter;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[IsGranted('ROLE_USER')]
final class DeliverableController extends AbstractController
{
    #[Route('/categories/{id}/images', name: 'app_deliverable_new', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(ProjectVoter::EDIT, new Expression('args["category"].getProject()'))]
    public function new(
        Request $request,
        DeliverableCategory $category,
        ValidatorInterface $validator,
        FileUploader $fileUploader,
        EntityManagerInterface $entityManager,
    ): Response {
        $project = $category->getProject();
        $redirect = $this->redirectToRoute('app_project_show', ['id' => $project->getId(), '_fragment' => 'category-'.$category->getId()]);

        $tooLargeMessage = \sprintf('L\'image est trop lourde. Maximum : %s.', $this->getMaxUploadSize());

        // Above post_max_size, PHP drops all the fields and files of the request, the CSRF token included.
        if (0 === $request->request->count() && 0 === $request->files->count() && $request->server->getInt('CONTENT_LENGTH') > 0) {
            $this->addFlash('error', $tooLargeMessage);

            return $redirect;
        }

        // Not getPayload(): when the form fields are missing, it decodes the body as JSON and throws an exception.
        if (!$this->isCsrfTokenValid('upload-'.$category->getId(), $request->request->getString('_token'))) {
            $this->addFlash('error', 'Le formulaire a expiré, réessaie.');

            return $redirect;
        }

        if ($category->isComplete()) {
            $this->addFlash('error', 'Cette catégorie est déjà complète.');

            return $redirect;
        }

        $file = $request->files->get('image');
        $violations = $validator->validate($file, [
            new NotNull(message: 'Choisis une image.'),
            new Image(
                maxSize: UploadedFile::getMaxFilesize(),
                mimeTypesMessage: 'Ce fichier n\'est pas une image.',
                maxSizeMessage: $tooLargeMessage,
                uploadIniSizeErrorMessage: $tooLargeMessage,
                uploadErrorMessage: 'L\'envoi de l\'image a échoué, réessaie.',
            ),
        ]);

        if (\count($violations) > 0) {
            $this->addFlash('error', $violations[0]->getMessage());

            return $redirect;
        }

        $deliverable = (new Deliverable())->setImageFile($fileUploader->upload($file));
        $category->addDeliverable($deliverable);
        $entityManager->persist($deliverable);
        $entityManager->flush();

        $this->addFlash('success', $category->isComplete()
            ? 'Image ajoutée. La catégorie « '.$category->getName().' » est complète !'
            : 'Image ajoutée.');

        return $redirect;
    }

    #[Route('/images/{id}/supprimer', name: 'app_deliverable_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(ProjectVoter::EDIT, new Expression('args["deliverable"].getCategory().getProject()'))]
    public function delete(Request $request, Deliverable $deliverable, EntityManagerInterface $entityManager): Response
    {
        $category = $deliverable->getCategory();

        if ($this->isCsrfTokenValid('delete-deliverable-'.$deliverable->getId(), $request->request->getString('_token'))) {
            // DeliverableFileListener deletes the file.
            $entityManager->remove($deliverable);
            $entityManager->flush();

            $this->addFlash('success', 'Image supprimée.');
        } else {
            $this->addFlash('error', 'Le formulaire a expiré, réessaie.');
        }

        return $this->redirectToRoute('app_project_show', [
            'id' => $category->getProject()->getId(),
            '_fragment' => 'category-'.$category->getId(),
        ]);
    }

    /**
     * The smallest of upload_max_filesize and post_max_size, for example "2 Mo".
     */
    private function getMaxUploadSize(): string
    {
        return round(UploadedFile::getMaxFilesize() / 1_048_576, 1).' Mo';
    }
}

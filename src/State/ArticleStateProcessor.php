<?php

namespace App\State;

use App\Entity\Tag;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Operation;
use Doctrine\ORM\EntityManagerInterface;
use ApiPlatform\State\ProcessorInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class ArticleStateProcessor implements ProcessorInterface
{
    private $_slugger;
    private $_entityManager;
    private $_security;
    public function __construct(
    #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $persistProcessor,
        private SluggerInterface $slugger,
        private EntityManagerInterface $entityManager,
        private Security $security
    ) {
        $this->_slugger = $slugger;
        $this->_entityManager = $entityManager;
        $this->_security = $security;
    }


    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = [])
    {
    // Define the slug only if the article isn't published
    if (!$data->isPublished()) {
        $data->setSlug(
            $this->_slugger->slug(strtolower($data->getTitle())). '-' .uniqid()
    );
    }
    // Set the updatedAt value if it's a PATCH request
    if ($operation instanceof Patch) {
        $data->setUpdatedAt(new \DateTimeImmutable());
    }

    $tagRepository = $this->_entityManager->getRepository(Tag::class);
    foreach ($data->getTags() as $tag) {
        $t = $tagRepository->findOneByLabel($tag->getLabel());
        // if the tag exists, don't persist it
        if ($t !== null) {
            $data->removeTag($tag);
            $data->addTag($t);
        } else {
            $this->_entityManager->persist($tag);
        }
    }

    if ($operation instanceof Post) {
        $data->setUser($this->_security->getUser());
    }

    $result = $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    return $result;
    }
}

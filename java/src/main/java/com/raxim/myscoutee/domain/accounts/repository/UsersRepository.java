package com.raxim.myscoutee.domain.accounts.repository;

import java.util.List;
import org.springframework.data.mongodb.repository.Query;
import com.raxim.myscoutee.domain.accounts.document.Users;

public interface UsersRepository extends PurgeProfiles<Users>, NotificationProfiles<Users>,
        FirebaseProfiles<Users> {
    @Query("{ 'userId': ?0, '$or': [ { 'integrationAccess.revision': ?1 }, { 'integrationAccess': null, '$expr': { '$eq': [?1, 0] } } ] }")
    @org.springframework.data.mongodb.repository.Update("{ '$set': { 'integrationAccess': ?2 } }")
    long updateIntegrationAccess(String userId, long expectedRevision,
            com.raxim.myscoutee.domain.integrations.dto.IntegrationAccess value);

    @Query("{ 'userId': ?0 }")
    @org.springframework.data.mongodb.repository.Update("{ '$set': { 'interfaceMode': ?1 } }")
    long updateInterfaceMode(String userId, String interfaceMode);

    List<Users> findByHostTier(String hostTier);

    @Query(value = "{}", sort = "{ 'name': 1, 'userId': 1 }", collation = "{ 'locale': 'en', 'strength': 2 }")
    List<Users> findAllByOrderByNameAscUserIdAsc();
    @Query("{ 'userId': ?0 }")
    @org.springframework.data.mongodb.repository.Update("{ '$set': { 'locationCoordinates': ?1, 'partitionKey': ?2 } }")
    long updateLocation(String userId, Users.LocationCoordinatesRecord coordinates, String partitionKey);
    List<Users> findByProfileStatus(String status);
}
